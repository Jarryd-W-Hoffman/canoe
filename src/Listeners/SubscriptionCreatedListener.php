<?php

namespace BillKit\Listeners;

use BillKit\Contracts\Billable;
use BillKit\Contracts\Services\SubscriptionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Paddle\Events\SubscriptionCreated;

/**
 * Settles a billable onto the subscription Paddle has just confirmed.
 *
 * Settling cancels any subscription that was billing the customer before,
 * which is a call to Paddle. It runs on the queue rather than inside the
 * webhook request, and a failure is retried: Paddle will not send the
 * webhook again once Cashier has stored the subscription, so the queue is
 * the only second chance. With the sync driver it runs inline, and a
 * failure is reported but not retried.
 */
class SubscriptionCreatedListener implements ShouldQueue
{
    /**
     * How many times to try before the job is recorded as failed.
     */
    public int $tries = 5;

    public function __construct(
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * Seconds to wait before each retry, backing off as failures persist.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(SubscriptionCreated $event): void
    {
        if ($event->billable instanceof Billable) {
            $this->subscriptions->settleOnNewSubscription($event->billable, $event->subscription);
        }
    }
}
