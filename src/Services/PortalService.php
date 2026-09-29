<?php

namespace BillKit\Services;

use BillKit\Billables\BillableConfiguration;
use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\SubscriptionRepository;
use BillKit\Contracts\Services\CheckoutService;
use BillKit\Contracts\Services\InvoiceService;
use BillKit\Contracts\Services\PaymentMethodService;
use BillKit\Contracts\Services\PortalService as PortalServiceContract;
use BillKit\Contracts\Services\SubscriptionService;
use BillKit\Enums\BillingInterval;
use BillKit\Enums\CancellationTiming;
use BillKit\Enums\PortalState;
use BillKit\Paddle\PaddleGateway;
use BillKit\Plans\PlanOffering;
use BillKit\Portal\AccountCredit;
use BillKit\Portal\OfferingPresenter;
use BillKit\Portal\PricePreviews;
use BillKit\Portal\UpcomingInvoice;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Paddle\Payment;
use LogicException;

class PortalService implements PortalServiceContract
{
    public function __construct(
        protected PaddleGateway $paddle,
        protected SubscriptionRepository $subscriptions,
        protected PaymentMethodService $paymentMethods,
        protected CheckoutService $checkout,
        protected InvoiceService $invoices,
        protected SubscriptionService $subscriptionService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function stateFor(Billable $billable, Request $request): array
    {
        $type = BillKit::guessBillableType($billable);

        // Guessing the type fails loudly for a model that is not configured,
        // so by here there is always a configuration.
        $configuration = BillKit::billable($type)
            ?? throw new LogicException("No billable is configured as [{$type}].");

        $subscription = $this->subscriptions->for($billable);

        $pendingCheckoutId = $this->checkout->pendingFor($billable);

        $current = $billable->currentOffering();

        $interval = $current?->interval;

        // Each of these is a Paddle call, so they are made only when a prop
        // that needs them is resolved, and at most once per request. The
        // requests that load deferred props, and invoice pages, then skip
        // the calls they have no use for.
        $cards = $this->once(fn () => new OfferingPresenter(
            PricePreviews::fetch($this->paddle, $billable, $configuration->plans(), $request->ip()),
            $this->subscriptionService->eligibleForTrial($billable),
            $configuration->chargePerSeat(),
        ));

        $upcoming = $this->once(fn () => UpcomingInvoice::fromPaddle(
            $subscription ? $this->paddle->nextTransaction($subscription) : null
        ));

        return [
            'state' => PortalState::for($subscription, (bool) $pendingCheckoutId)->value,
            'subscribed' => $this->subscriptionService->isSubscribed($billable),
            'currentPlan' => fn () => $current ? $cards()->present($current) : null,
            'currentInterval' => $interval?->value,
            'defaultInterval' => ($interval ?? BillingInterval::Monthly)->value,
            'plans' => fn () => $this->planCards($configuration, $cards()),
            'trial' => [
                'onTrial' => (bool) $subscription?->onTrial(),
                'endsAt' => $subscription?->trial_ends_at?->toDateTimeString(),
            ],
            'customer' => [
                'cancelsAt' => $subscription?->ends_at?->toDateTimeString(),
                'pausedAt' => $subscription?->paused_at?->toDateTimeString(),
            ],
            'cancellation' => [
                'policy' => BillKit::cancellationPolicy()->value,
                'timings' => array_map(
                    fn (CancellationTiming $timing) => $timing->value,
                    BillKit::cancellationPolicy()->timings(),
                ),
            ],
            // Whether the customer may pause, and when a pause takes effect.
            'pausing' => BillKit::pausePolicy()->value,
            // How a plan change is billed, so the portal describes the charge
            // the customer will actually see.
            'proration' => BillKit::prorates()->value,
            'seat' => [
                'enabled' => $billable->chargePerSeat(),
                'count' => $billable->seatCount(),
                'label' => $billable->seatName(),
                'plural' => Str::plural($billable->seatName()),
                'max' => $configuration->maxSeats(),
            ],

            // Everything else Paddle has to be asked for is deferred: the page
            // paints without it, and the client loads each group in parallel.
            'lastPayment' => Inertia::defer(
                fn () => $this->payment($subscription ? $this->subscriptions->lastPayment($subscription) : null), 'payments',
            ),
            // Built from the upcoming invoice, which carries the account credit
            // that may pay for it, rather than from a second call to Paddle.
            'nextPayment' => Inertia::defer(
                fn () => $this->presentNextPayment($upcoming()), 'payments',
            ),
            'paymentMethod' => Inertia::defer(
                fn () => $this->paymentMethods->currentFor($billable)->toArray(), 'payment-method',
            ),
            'invoices' => Inertia::defer(
                fn () => $this->invoices->historyFor($billable, $type, $upcoming()), 'invoices',
            ),
            'upcomingInvoice' => Inertia::defer(
                fn () => $upcoming()?->toArray(), 'invoices',
            ),
            'accountCredit' => Inertia::defer(
                fn () => $this->accountCredit($billable)?->toArray(), 'account-credit',
            ),

            'pendingCheckoutId' => $pendingCheckoutId,
            'paddle' => BillKit::paddleConfiguration(),
            'routes' => $this->routesFor($billable, $type),
            'dashboardUrl' => $configuration->dashboardUrl(),
            'termsUrl' => BillKit::termsUrl(),
            'privacyUrl' => BillKit::privacyUrl(),
            'brandColor' => BillKit::brandColor(),
            'brandLogo' => BillKit::brandLogo(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function statusFor(Billable $billable): array
    {
        return [
            'pending' => (bool) $this->checkout->pendingFor($billable),
            'subscribed' => $this->subscriptionService->isSubscribed($billable),
        ];
    }

    /**
     * The endpoints the portal calls, scoped to the billable it is showing.
     *
     * @return array<string, string>
     */
    protected function routesFor(Billable $billable, string $type): array
    {
        $route = fn (string $name) => route('billkit.billable.'.$name, [
            'type' => $type,
            'id' => $billable->getKey(),
        ]);

        return [
            'status' => $route('status'),
            'subscribe' => $route('subscription.store'),
            'changePlan' => $route('subscription.update'),
            'cancel' => $route('subscription.cancel'),
            'pause' => $route('subscription.pause'),
            'resume' => $route('subscription.resume'),
            'paymentMethod' => $route('subscription.payment-method.update'),
            'pendingCheckout' => $route('pending-checkout.store'),
        ];
    }

    /**
     * The plan cards on offer, grouped by the interval they are billed on.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function planCards(BillableConfiguration $configuration, OfferingPresenter $cards): array
    {
        $inventory = $configuration->plans();

        $grouped = [];

        foreach (BillingInterval::cases() as $interval) {
            $grouped[$interval->value] = $inventory->available($interval)
                ->map(fn (PlanOffering $offering) => $cards->present($offering))
                ->values()
                ->all();
        }

        return $grouped;
    }

    /**
     * Wrap a callback so it runs on first use and its answer is reused.
     *
     * @template TValue
     *
     * @param  callable(): TValue  $callback
     * @return Closure(): TValue
     */
    protected function once(callable $callback): Closure
    {
        $resolved = false;

        $value = null;

        return function () use ($callback, &$resolved, &$value) {
            if (! $resolved) {
                $value = $callback();

                $resolved = true;
            }

            /** @var TValue $value */
            return $value;
        };
    }

    /**
     * The account credit the billable has to spend, if any.
     *
     * A billable that has never checked out has no customer at Paddle, and
     * so no credit, and Paddle is not asked.
     */
    protected function accountCredit(Billable $billable): ?AccountCredit
    {
        $customerId = $billable->paddleId();

        return $customerId ? AccountCredit::fromPaddle($this->paddle->creditBalances($customerId)) : null;
    }

    /**
     * The next payment, with the account credit that pays part or all of it.
     *
     * @return array<string, mixed>|null
     */
    protected function presentNextPayment(?UpcomingInvoice $upcoming): ?array
    {
        return $upcoming ? [
            'amount' => $upcoming->due,
            'total' => $upcoming->total,
            'credit' => $upcoming->credit,
            'coveredByCredit' => $upcoming->coveredByCredit,
            'currency' => $upcoming->currency,
            'date' => $upcoming->startsAt,
        ] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function payment(?Payment $payment): ?array
    {
        return $payment ? [
            'amount' => $payment->amount(),
            'currency' => $payment->currency,
            'date' => $payment->date()->toDateTimeString(),
        ] : null;
    }
}
