<?php

namespace Payable\Listeners;

use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Exceptions\PaddleException;
use Laravel\Paddle\Subscription;
use Payable\Actions\ClearPendingCheckout;
use Payable\Contracts\Billable;

/**
 * Settles a billable onto the subscription Paddle has just confirmed.
 */
class SubscriptionCreatedListener
{
    /**
     * The statuses under which a subscription is still being billed.
     */
    private const BILLING_STATUSES = [
        Subscription::STATUS_ACTIVE,
        Subscription::STATUS_TRIALING,
        Subscription::STATUS_PAST_DUE,
    ];

    public function __construct(
        protected ClearPendingCheckout $clearPendingCheckout,
    ) {}

    public function handle(SubscriptionCreated $event): void
    {
        if (! $event->billable instanceof Billable) {
            return;
        }

        ($this->clearPendingCheckout)($event->billable);

        $this->cancelSiblings($event->billable, $event->subscription);
    }

    /**
     * Cancel any other subscription still billing the same billable, so it
     * is never charged for two plans at once.
     */
    protected function cancelSiblings(Billable $billable, Subscription $subscription): void
    {
        $billable->subscriptions()
            ->whereKeyNot($subscription->getKey())
            ->whereIn('status', self::BILLING_STATUSES)
            ->get()
            ->each(function (Subscription $sibling) {
                try {
                    $sibling->cancel();
                } catch (PaddleException) {
                    // Paddle may have canceled it already.
                }
            });
    }
}
