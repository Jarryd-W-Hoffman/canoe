<?php

namespace Payable\Actions;

use Payable\Contracts\Billable;

/**
 * Forget the checkout a billable was waiting on, so the portal stops
 * showing it as pending.
 */
class ClearPendingCheckout
{
    public function __invoke(Billable $billable): void
    {
        $billable->recordPendingCheckout(null);
    }
}
