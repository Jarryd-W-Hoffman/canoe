<?php

namespace Payable\Http\Requests;

use Payable\Enums\BillingInterval;

/**
 * A request to move an existing subscription onto another plan.
 */
class ChangePlanRequest extends PlanRequest
{
    /**
     * Fall back to the interval the billable is already being billed on, so
     * a request that changes only the seat count keeps its current cycle.
     */
    protected function defaultInterval(): BillingInterval
    {
        $priceId = $this->billable()->subscription()?->items->first()?->price_id;

        return $this->billable()->planInventory()->findByPriceId($priceId)?->interval
            ?? BillingInterval::Monthly;
    }
}
