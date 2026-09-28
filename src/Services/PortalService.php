<?php

namespace Payable\Services;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Paddle\Payment;
use Payable\Billables\BillableConfiguration;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\SubscriptionRepository;
use Payable\Contracts\Services\CheckoutService;
use Payable\Contracts\Services\InvoiceService;
use Payable\Contracts\Services\PaymentMethodService;
use Payable\Contracts\Services\PortalService as PortalServiceContract;
use Payable\Contracts\Services\SubscriptionService;
use Payable\Enums\BillingInterval;
use Payable\Enums\CancellationTiming;
use Payable\Enums\PortalState;
use Payable\Paddle\PaddleGateway;
use Payable\Payable;
use Payable\Plans\PlanOffering;
use Payable\Portal\OfferingPresenter;
use Payable\Portal\PricePreviews;
use Payable\Portal\UpcomingInvoice;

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
        $type = Payable::guessBillableType($billable);

        $configuration = Payable::billable($type);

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
                'policy' => Payable::cancellationPolicy()->value,
                'timings' => array_map(
                    fn (CancellationTiming $timing) => $timing->value,
                    Payable::cancellationPolicy()->timings(),
                ),
            ],
            // How a plan change is billed, so the portal describes the charge
            // the customer will actually see.
            'proration' => Payable::prorates()->value,
            'seat' => [
                'enabled' => $billable->chargePerSeat(),
                'count' => $billable->seatCount(),
                'label' => $billable->seatName(),
                'max' => $configuration->maxSeats(),
            ],

            // Everything else Paddle has to be asked for is deferred: the page
            // paints without it, and the client loads each group in parallel.
            'lastPayment' => Inertia::defer(
                fn () => $this->payment($subscription?->lastPayment()), 'payments',
            ),
            'nextPayment' => Inertia::defer(
                fn () => $this->payment($subscription ? $this->paddle->nextPayment($subscription) : null), 'payments',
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

            'pendingCheckoutId' => $pendingCheckoutId,
            'paddle' => Payable::paddleConfiguration(),
            'routes' => $this->routesFor($billable, $type),
            'dashboardUrl' => $configuration->dashboardUrl(),
            'termsUrl' => Payable::termsUrl(),
            'privacyUrl' => Payable::privacyUrl(),
            'brandColor' => Payable::brandColor(),
            'brandLogo' => Payable::brandLogo(),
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
        $route = fn (string $name) => route('payable.billable.'.$name, [
            'type' => $type,
            'id' => $billable->getKey(),
        ]);

        return [
            'status' => $route('status'),
            'subscribe' => $route('subscription.store'),
            'changePlan' => $route('subscription.update'),
            'cancel' => $route('subscription.cancel'),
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

            return $value;
        };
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
