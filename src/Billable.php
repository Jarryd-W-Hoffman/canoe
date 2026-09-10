<?php

namespace Payable;

use Laravel\Paddle\Billable as CashierBillable;

trait Billable
{
    use CashierBillable;

    /**
     * Boot the billable trait.
     *
     * @return void
     */
    public static function bootBillable()
    {
        static::created(function ($billable) {
            if (! $billable->customer) {
                $configuration = Payable::configurationFor($billable);

                if ($configuration && $configuration->plans()->isNotEmpty()) {
                    $billable->createAsCustomer();
                }
            }
        });
    }

    /**
     * Get the current subscription plan for the billable.
     *
     * @return Plan|null
     */
    public function sparkPlan()
    {
        if (! $this->subscribed()) {
            return null;
        }

        return $this->planInventory()->findPlanByPrice(
            $this->subscription()->items->first()->price_id
        );
    }

    /**
     * Get the plan inventory for the billable.
     *
     * @return PlanInventory
     */
    public function planInventory()
    {
        if (! ($config = Payable::configurationFor($this))) {
            return PlanInventory::create($this, []);
        }

        return $config->plans();
    }

    /**
     * Get the number of seats currently subscribed.
     *
     * @return int
     */
    public function seatCount()
    {
        if ($subscription = $this->subscription()) {
            return (int) $subscription->items->sum('quantity');
        }

        return 1;
    }

    /**
     * Get the label used when billing per seat.
     *
     * @return string
     */
    public function seatName()
    {
        return optional(Payable::configurationFor($this))->seatName() ?? 'seat';
    }

    /**
     * Determine if the billable is billed per seat.
     *
     * @return bool
     */
    public function chargePerSeat()
    {
        return (bool) optional(
            Payable::configurationFor($this)
        )->chargePerSeat();
    }

    /**
     * Get the pending checkout ID for the billable.
     *
     * @return string|null
     */
    public function pendingCheckoutId()
    {
        return $this->customer?->pending_checkout_id;
    }

    /**
     * Get the Paddle customer ID for the billable.
     *
     * @return string|null
     */
    public function paddleId()
    {
        return $this->customer?->paddle_id;
    }
}
