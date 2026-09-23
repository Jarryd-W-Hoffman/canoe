<?php

namespace Payable;

use Laravel\Paddle\Billable as CashierBillable;
use Payable\Plans\PlanInventory;
use Payable\Plans\PlanOffering;

trait Billable
{
    use CashierBillable;

    /**
     * Boot the billable trait.
     */
    public static function bootBillable(): void
    {
        static::created(function ($billable) {
            if ($billable->customer) {
                return;
            }

            if ($billable->planInventory()->isNotEmpty()) {
                $billable->createAsCustomer();
            }
        });
    }

    /**
     * The plan and interval the billable is currently subscribed to.
     */
    public function currentOffering(): ?PlanOffering
    {
        if (! $this->subscribed()) {
            return null;
        }

        return $this->planInventory()->findByPriceId(
            $this->subscription()->items->first()?->price_id
        );
    }

    /**
     * The plans this billable may subscribe to.
     */
    public function planInventory(): PlanInventory
    {
        return Payable::configurationFor($this)?->plans()
            ?? PlanInventory::empty(static::class);
    }

    /**
     * The number of seats currently subscribed.
     */
    public function seatCount(): int
    {
        return (int) ($this->subscription()?->items->sum('quantity') ?: 1);
    }

    /**
     * The label used when billing per seat.
     */
    public function seatName(): string
    {
        return Payable::configurationFor($this)?->seatName() ?? 'seat';
    }

    /**
     * Determine if the billable is billed per seat.
     */
    public function chargePerSeat(): bool
    {
        return (bool) Payable::configurationFor($this)?->chargePerSeat();
    }

    /**
     * The checkout the billable has completed but not yet had confirmed.
     */
    public function pendingCheckoutId(): ?string
    {
        return $this->customer?->pending_checkout_id;
    }

    /**
     * The Paddle customer ID for the billable.
     */
    public function paddleId(): ?string
    {
        return $this->customer?->paddle_id;
    }
}
