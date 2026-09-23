<?php

namespace Payable\Listeners;

use Laravel\Paddle\Events\SubscriptionCreated;
use Payable\Contracts\Billable;
use Payable\Contracts\Services\SubscriptionService;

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
