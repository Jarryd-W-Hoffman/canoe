<?php

namespace Payable\Actions;

use Illuminate\Database\Eloquent\Model;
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
    public function __invoke(Model $billable, string $checkoutId): void
    {
        if (! $billable->customer) {
            throw BillingException::withoutBillingProfile();
        }

        $billable->customer->forceFill(['pending_checkout_id' => $checkoutId])->save();
    }
}
