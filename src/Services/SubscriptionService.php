<?php

namespace BillKit\Services;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\SubscriptionRepository;
use BillKit\Contracts\Services\CheckoutService;
use BillKit\Contracts\Services\SubscriptionService as SubscriptionServiceContract;
use BillKit\Enums\CancellationTiming;
use BillKit\Enums\SubscriptionStatus;
use BillKit\Exceptions\BillingException;
use BillKit\Exceptions\PaddleRequestFailed;
use BillKit\Paddle\PaddleGateway;
use BillKit\Plans\PlanOffering;
use Laravel\Paddle\Subscription;

class SubscriptionService implements SubscriptionServiceContract
{
    public function __construct(
        protected SubscriptionRepository $subscriptions,
        protected CheckoutService $checkout,
        protected PaddleGateway $paddle,
    ) {}

    public function isSubscribed(Billable $billable): bool
    {
        return (bool) $billable->subscribed();
    }

    public function isPastDue(Billable $billable): bool
    {
        return $billable->isPastDue();
    }

    public function isPaused(Billable $billable): bool
    {
        return (bool) $this->subscriptions->for($billable)?->paused();
    }

    public function eligibleForTrial(Billable $billable): bool
    {
        if (! BillKit::configurationFor($billable)?->allowsTrials()) {
            return false;
        }

        return ! $this->subscriptions->hasEverSubscribed($billable);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BillingException
     */
    public function subscribe(Billable $billable, PlanOffering $offering, int $seats = 1): array
    {
        // Not just a billing subscription: a paused one still belongs to the
        // customer, and selling them a second alongside it would leave two
        // subscriptions at Paddle for one customer.
        if (SubscriptionStatus::isLiveSubscription($this->subscriptions->for($billable))) {
            throw BillingException::alreadySubscribed();
        }

        // A customer who has paid is not subscribed until Paddle's webhook
        // says so. Selling them another checkout meanwhile would leave them
        // paying for two subscriptions, and settling on the second only
        // cancels the first at the end of the period they paid twice for.
        if ($this->checkout->pendingFor($billable)) {
            throw BillingException::checkoutPending();
        }

        $this->assertEligible($billable, $offering);

        $this->assertSeatsOffered($billable, $offering, $seats);

        return PaddleRequestFailed::translating(
            'Unable to start the checkout session.',
            fn () => $this->checkout->sessionFor($billable, $offering, $seats, $this->eligibleForTrial($billable)),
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

        $this->assertSeatsOffered($billable, $offering, $seats);

        $currentPriceId = $billable->currentPriceId();

        $staying = $offering->billedUnder($currentPriceId);

        if ($staying && $seats === null) {
            throw BillingException::alreadyOnPlan();
        }

        // Changing seats keeps the price the subscription is on, which may be
        // the trial price; a new plan is always sold at its regular price, as
        // a trial is never granted by a swap.
        $priceId = $staying ? $currentPriceId : $offering->priceId;

        PaddleRequestFailed::translating(
            'We are unable to update your plan right now.',
            fn () => $this->paddle->swap(
                $subscription,
                $seats === null ? [$priceId] : [$priceId => max(1, $seats)],
                BillKit::prorates()->value,
            ),
        );
    }

    /**
     * Cancel the billable's subscription.
     *
     * Ending at the end of the paid period and ending on the spot are
     * different enough to be guarded differently. A subscription already
     * scheduled to cancel has nothing left to schedule, but it can still
     * be ended now — which is the whole point of asking for that — and the
     * same is true of a paused one.
     *
     * @throws BillingException
     */
    public function cancel(Billable $billable, ?CancellationTiming $timing = null): void
    {
        $policy = BillKit::cancellationPolicy();

        $timing ??= $policy->default();

        if (! $policy->allows($timing)) {
            throw BillingException::cancellationTimingNotAllowed();
        }

        $subscription = $this->subscriptions->for($billable);

        if ($timing->isImmediate()) {
            $this->assertCanCancelNow($subscription);
        } else {
            $this->assertCanCancelAtPeriodEnd($subscription);
        }

        PaddleRequestFailed::translating(
            'We are unable to cancel your subscription right now.',
            fn () => $this->paddle->cancel($subscription, $timing->isImmediate()),
        );
    }

    /**
     * Anything the customer still holds can be ended on the spot.
     *
     * @phpstan-assert Subscription $subscription
     *
     * @throws BillingException
     */
    protected function assertCanCancelNow(?Subscription $subscription): void
    {
        if (! SubscriptionStatus::isLiveSubscription($subscription)) {
            throw BillingException::nothingToCancel();
        }
    }

    /**
     * @phpstan-assert Subscription $subscription
     *
     * @throws BillingException
     */
    protected function assertCanCancelAtPeriodEnd(?Subscription $subscription): void
    {
        if (! $subscription || $subscription->canceled() || $subscription->onGracePeriod()) {
            throw BillingException::nothingToCancel();
        }

        // A paused subscription has no billing period left to run out.
        if ($subscription->paused()) {
            throw BillingException::pausedSubscriptionCannotBeCanceled();
        }
    }

    /**
     * Pause the billable's subscription, as the configured policy says.
     *
     * Only a subscription that is running and paid up can pause: one whose
     * payment failed must be put right first, one set to cancel has an end
     * already, and one paused, or set to pause, has nothing left to do.
     *
     * @throws BillingException
     */
    public function pause(Billable $billable): void
    {
        $policy = BillKit::pausePolicy();

        if (! $policy->allowsPausing()) {
            throw BillingException::pausingNotOffered();
        }

        $subscription = $this->subscriptions->for($billable);

        if (! $subscription || $subscription->canceled()) {
            throw BillingException::nothingToPause();
        }

        if ($subscription->paused() || $subscription->onPausedGracePeriod()) {
            throw BillingException::alreadyPaused();
        }

        if ($subscription->pastDue()) {
            throw BillingException::pastDueSubscriptionCannotBePaused();
        }

        if ($subscription->onGracePeriod()) {
            throw BillingException::cancelingSubscriptionCannotBePaused();
        }

        PaddleRequestFailed::translating(
            'We are unable to pause your subscription right now.',
            fn () => $this->paddle->pause($subscription, $policy->isImmediate()),
        );
    }

    /**
     * Put a subscription back the way it was.
     *
     * That means three different things. A subscription scheduled to cancel
     * has the cancellation called off; one scheduled to pause has the pause
     * called off; a paused one is started again. All read as "resume" to the
     * customer, and a subscription that is none of them has nothing to
     * resume.
     *
     * @throws BillingException
     */
    public function resume(Billable $billable): void
    {
        $subscription = $this->subscriptions->for($billable);

        if ($subscription?->paused() || $subscription?->onPausedGracePeriod()) {
            PaddleRequestFailed::translating(
                'We are unable to resume your subscription right now.',
                fn () => $this->paddle->resume($subscription),
            );

            return;
        }

        if (! $subscription?->onGracePeriod()) {
            throw BillingException::nothingToResume();
        }

        PaddleRequestFailed::translating(
            'We are unable to resume your subscription right now.',
            fn () => $this->paddle->stopCancelation($subscription),
        );
    }

    /**
     * Settle a billable onto a newly confirmed subscription.
     *
     * The checkout it was waiting on is done with, and any subscription
     * that was billing it beforehand is canceled so it is never charged
     * for two plans at once.
     *
     * Only BillKit's own subscription is settled. The application may sell
     * others through Cashier under a type of its own — an add-on, say — and
     * those neither end the wait on a BillKit checkout nor cancel the plan,
     * and the plan never cancels them.
     *
     * A failure is left to propagate. Swallowing one would leave the
     * customer paying for both subscriptions with nobody told; thrown, it
     * is reported and the queued listener tries again. A retry skips any
     * subscription an earlier attempt already scheduled to cancel, and one
     * Paddle has canceled since has dropped out of the query by then.
     */
    public function settleOnNewSubscription(Billable $billable, Subscription $subscription): void
    {
        if ($subscription->type !== Subscription::DEFAULT_TYPE) {
            return;
        }

        $this->checkout->clearPending($billable);

        $this->subscriptions->othersStillBilling($billable, $subscription)
            ->reject(fn (Subscription $sibling) => $sibling->onGracePeriod())
            ->each(fn (Subscription $sibling) => $this->paddle->cancel($sibling));
    }

    /**
     * Assert the billable may be billed for the given number of seats.
     *
     * A plan not billed per seat is subscribed to for one, whatever the
     * request asks for, so a request for more cannot reach Paddle.
     *
     * @throws BillingException
     */
    protected function assertSeatsOffered(Billable $billable, PlanOffering $offering, ?int $seats): void
    {
        $perSeat = (bool) BillKit::configurationFor($billable)?->chargesPerSeat($offering);

        if ($seats !== null && $seats > 1 && ! $perSeat) {
            throw BillingException::seatsNotOffered();
        }
    }

    /**
     * Assert the application does not veto the billable moving onto the
     * given offering.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function assertEligible(Billable $billable, PlanOffering $offering): void
    {
        BillKit::configurationFor($billable)?->validatePlanEligibility($billable, $offering);
    }
}
