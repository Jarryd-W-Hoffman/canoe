<?php

namespace Payable\Listeners;

use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Exceptions\PaddleException;
use Laravel\Paddle\Subscription;

class SubscriptionCreatedListener
{
    /**
     * Handle the given event.
     *
     * @param  \Laravel\Paddle\Events\SubscriptionCreated  $event
     * @return void
     */
    public function handle(SubscriptionCreated $event)
    {
        if ($event->billable->customer) {
            $event->billable->customer->forceFill([
                'pending_checkout_id' => null,
            ])->save();
        }

        // Cancel any other active subscriptions for the billable so that
        // at most one subscription exists at a time...
        $event->billable->subscriptions()
            ->whereKeyNot($event->subscription->getKey())
            ->whereIn('status', [
                Subscription::STATUS_ACTIVE,
                Subscription::STATUS_TRIALING,
                Subscription::STATUS_PAST_DUE,
            ])
            ->get()
            ->each(function (Subscription $subscription) use ($event) {
                try {
                    $subscription->cancel();
                } catch (PaddleException $e) {
                    // The other subscription may have already been canceled.
                }
            });
    }
}