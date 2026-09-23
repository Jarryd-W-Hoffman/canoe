<?php

namespace Payable\Services;

use Laravel\Paddle\Exceptions\PaddleException;
use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\SubscriptionRepository;
use Payable\Contracts\Services\CheckoutService;
use Payable\Contracts\Services\SubscriptionService as SubscriptionServiceContract;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;
use Payable\Payable;
use Payable\Plans\PlanOffering;

class SubscriptionService implements SubscriptionServiceContract
{
    public function __construct(
        protected SubscriptionRepository $subscriptions,
        protected CheckoutService $checkout,
    ) {}

    public function isSubscribed(Billable $billable): bool
    {
        return (bool) $billable->subscribed();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BillingException
     */
    public function subscribe(Billable $billable, PlanOffering $offering, int $seats = 1): array
    {
        if ($billable->subscribed()) {
            throw BillingException::alreadySubscribed();
        }

        $this->assertEligible($billable, $offering);

        return PaddleRequestFailed::translating(
            'Unable to start the checkout session.',
            fn () => $this->checkout->sessionFor($billable, $offering, $seats),
        );
    }

    /**
     * @throws BillingException
     */
    public function changePlan(Billable $billable, PlanOffering $offering, ?int $seats = null): void
    {
        $subscription = $this->subscriptions->for($billable);

        if (! $subscription?->valid()) {
            throw BillingException::notSubscribed();
        }

        $this->assertEligible($billable, $offering);

        if ($subscription->hasPrice($offering->priceId) && $seats === null) {
            throw BillingException::alreadyOnPlan();
        }

        $subscription->setProrationBehavior(Payable::prorates()->value);

        PaddleRequestFailed::translating(
            'We are unable to update your plan right now.',
            fn () => $subscription->swap(
                $seats === null ? [$offering->priceId] : [$offering->priceId => max(1, $seats)]
            ),
        );
    }

    /**
     * @throws BillingException
     */
    public function cancel(Billable $billable): void
    {
        $subscription = $this->subscriptions->for($billable);

        if (! $subscription || $subscription->canceled() || $subscription->onGracePeriod()) {
            throw BillingException::nothingToCancel();
        }

        if ($subscription->paused()) {
            throw BillingException::pausedSubscriptionCannotBeCanceled();
        }

        PaddleRequestFailed::translating(
            'We are unable to cancel your subscription right now.',
            fn () => $subscription->cancel(),
        );
    }

    /**
     * @throws BillingException
     */
    public function resume(Billable $billable): void
    {
        $subscription = $this->subscriptions->for($billable);

        if (! $subscription?->onGracePeriod()) {
            throw BillingException::nothingToResume();
        }

        PaddleRequestFailed::translating(
            'We are unable to resume your subscription right now.',
            fn () => $subscription->stopCancelation(),
        );
    }

    /**
     * Settle a billable onto a newly confirmed subscription.
     *
     * The checkout it was waiting on is done with, and any subscription
     * that was billing it beforehand is canceled so it is never charged
     * for two plans at once.
     */
    public function settleOnNewSubscription(Billable $billable, Subscription $subscription): void
    {
        $this->checkout->clearPending($billable);

        $this->subscriptions->othersStillBilling($billable, $subscription)
            ->each(function (Subscription $sibling) {
                try {
                    $sibling->cancel();
                } catch (PaddleException) {
                    // Paddle may have canceled it already.
                }
            });
    }

    /**
     * Assert the application does not veto the billable moving onto the
     * given offering.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function assertEligible(Billable $billable, PlanOffering $offering): void
    {
        Payable::configurationFor($billable)?->validatePlanEligibility($billable, $offering);
    }
}
