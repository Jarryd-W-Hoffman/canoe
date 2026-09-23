<?php

namespace Payable\Listeners;

use Laravel\Paddle\Events\TransactionCompleted;
use Payable\Contracts\Billable;
use Payable\Contracts\Services\CheckoutService;

/**
 * Releases the portal from its pending state once any checkout completes.
 *
 * Some checkouts never create a subscription — a payment method update,
 * for instance — so waiting only on the subscription webhook would leave
 * the portal spinning for a confirmation that never arrives.
 */
class TransactionCompletedListener
{
    public function __construct(
        protected CheckoutService $checkout,
    ) {}

    public function handle(TransactionCompleted $event): void
    {
        if ($event->billable instanceof Billable) {
            $this->checkout->clearPending($event->billable);
        }
    }
}
