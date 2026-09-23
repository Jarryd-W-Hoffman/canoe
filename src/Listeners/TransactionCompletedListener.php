<?php

namespace Payable\Listeners;

use Laravel\Paddle\Events\TransactionCompleted;
use Payable\Actions\ClearPendingCheckout;
use Payable\Contracts\Billable;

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
        protected ClearPendingCheckout $clearPendingCheckout,
    ) {}

    public function handle(TransactionCompleted $event): void
    {
        if ($event->billable instanceof Billable) {
            ($this->clearPendingCheckout)($event->billable);
        }
    }
}
