<?php

namespace Payable\Services;

use Illuminate\Http\Request;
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

        $prices = PricePreviews::fetch($this->paddle, $billable, $configuration->plans(), $request->ip());

        $cards = new OfferingPresenter($prices);

        $upcoming = UpcomingInvoice::fromPaddle(
            $subscription ? $this->paddle->nextTransaction($subscription) : null
        );

        return [
            'state' => PortalState::for($subscription, (bool) $pendingCheckoutId)->value,
            'subscribed' => $this->subscriptionService->isSubscribed($billable),
            'currentPlan' => $current ? $cards->present($current) : null,
            'currentInterval' => $interval?->value,
            'defaultInterval' => ($interval ?? BillingInterval::Monthly)->value,
            'plans' => $this->planCards($configuration, $cards),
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
            'seat' => [
                'enabled' => $billable->chargePerSeat(),
                'count' => $billable->seatCount(),
                'label' => $billable->seatName(),
                'max' => $configuration->maxSeats(),
            ],
            'invoices' => $this->invoices->historyFor($billable, $type, $upcoming),
            'paymentMethod' => $this->paymentMethods->currentFor($billable)->toArray(),
            'lastPayment' => $this->payment($subscription?->lastPayment()),
            'nextPayment' => $this->payment($subscription ? $this->paddle->nextPayment($subscription) : null),
            'upcomingInvoice' => $upcoming?->toArray(),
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
