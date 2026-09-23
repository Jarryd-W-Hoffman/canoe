<?php

namespace Payable\Portal;

use Illuminate\Http\Request;
use Laravel\Paddle\Payment;
use Laravel\Paddle\Subscription;
use Payable\Billables\BillableConfiguration;
use Payable\Contracts\Billable;
use Payable\Enums\BillingInterval;
use Payable\Enums\PortalState;
use Payable\Paddle\PaddleGateway;
use Payable\Payable;
use Payable\Plans\PlanOffering;

/**
 * Everything the billing portal needs to render itself, assembled once
 * and handed to the page as JSON.
 */
class PortalViewModel
{
    public function __construct(
        protected PaddleGateway $paddle,
        protected PaymentMethodLocator $paymentMethods,
        protected InvoiceHistory $invoices,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function for(Billable $billable, Request $request): array
    {
        $type = Payable::guessBillableType($billable);

        $configuration = Payable::billable($type);

        $subscription = $billable->subscription();

        $current = $billable->currentOffering();

        $interval = $current?->interval;

        $prices = PricePreviews::fetch($this->paddle, $billable, $configuration->plans(), $request->ip());

        $cards = new OfferingPresenter($prices);

        $upcoming = UpcomingInvoice::fromPaddle(
            $subscription ? $this->paddle->nextTransaction($subscription) : null
        );

        return [
            'state' => PortalState::for($subscription, (bool) $billable->pendingCheckoutId())->value,
            'subscribed' => (bool) $billable->subscribed(),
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
            'seat' => [
                'enabled' => $billable->chargePerSeat(),
                'count' => $billable->seatCount(),
                'label' => $billable->seatName(),
            ],
            'invoices' => $this->invoices->for($billable, $type, $upcoming),
            'paymentMethod' => $this->paymentMethods->for($billable, $subscription)->toArray(),
            'lastPayment' => $this->payment($subscription?->lastPayment()),
            'nextPayment' => $this->payment($this->nextPayment($subscription)),
            'upcomingInvoice' => $upcoming?->toArray(),
            'pendingCheckoutId' => $billable->pendingCheckoutId(),
            'paddle' => Payable::paddleConfiguration(),
            'portalPath' => Payable::path(),
            'dashboardUrl' => $configuration->dashboardUrl(),
            'termsUrl' => Payable::termsUrl(),
            'privacyUrl' => Payable::privacyUrl(),
            'brandColor' => Payable::brandColor(),
            'brandLogo' => Payable::brandLogo(),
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

    protected function nextPayment(?Subscription $subscription): ?Payment
    {
        return $subscription ? $this->paddle->nextPayment($subscription) : null;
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
