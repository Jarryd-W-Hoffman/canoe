<?php

namespace Payable\Actions;

use Payable\Contracts\Billable;
use Payable\Exceptions\BillingException;

/**
 * Remember the checkout a customer has just completed so the portal can
 * show it as pending until Paddle's webhook confirms the subscription.
 */
class RecordPendingCheckout
{
    /**
     * @throws BillingException
     */
    public function __invoke(Billable $billable, string $checkoutId): void
    {
        if (! $billable->hasBillingProfile()) {
            throw BillingException::withoutBillingProfile();
        }

        $billable->recordPendingCheckout($checkoutId);
    }
}
