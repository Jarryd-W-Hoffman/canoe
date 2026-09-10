<?php

namespace Payable\Listeners;

use Laravel\Paddle\Events\TransactionCompleted;

class TransactionCompletedListener
{
    /**
     * Handle the given event.
     *
     * Clearing the pending checkout on `transaction.completed` covers
     * checkouts that never create a subscription, such as payment method
     * updates, so the portal never gets stuck waiting for a webhook that
     * will never arrive.
     *
     * @param  \Laravel\Paddle\Events\TransactionCompleted  $event
     * @return void
     */
    public function handle(TransactionCompleted $event)
    {
        if ($event->billable->customer) {
            $event->billable->customer->forceFill([
                'pending_checkout_id' => null,
            ])->save();
        }
    }
}