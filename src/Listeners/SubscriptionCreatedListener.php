<?php

namespace BillKit\Listeners;

use BillKit\Contracts\Billable;
use BillKit\Contracts\Services\SubscriptionService;
use Laravel\Paddle\Events\SubscriptionCreated;

/**
 * Settles a billable onto the subscription Paddle has just confirmed.
 */
class SubscriptionCreatedListener
{
    public function __construct(
        protected SubscriptionService $subscriptions,
    ) {}

    public function handle(SubscriptionCreated $event): void
    {
        if ($event->billable instanceof Billable) {
            $this->subscriptions->settleOnNewSubscription($event->billable, $event->subscription);
        }
    }
}
