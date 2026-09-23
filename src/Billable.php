<?php

namespace Payable;

use Laravel\Paddle\Billable as CashierBillable;
use Laravel\Paddle\SubscriptionItem;
use Payable\Plans\PlanInventory;
use Payable\Plans\PlanOffering;

/**
 * Gives a model everything Payable needs to bill it.
 *
 * A model using this trait satisfies the Payable\Contracts\Billable
 * contract and should declare that it implements it.
 */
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
        return $this->subscribed()
            ? $this->planInventory()->findByPriceId($this->currentPriceId())
            : null;
    }

    /**
     * The Paddle price the billable's subscription is billed under.
     */
    public function currentPriceId(): ?string
    {
        $item = $this->subscription()?->items->first();

        return $item instanceof SubscriptionItem ? $item->price_id : null;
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
     * Determine if the billable has a Paddle customer to bill.
     */
    public function hasBillingProfile(): bool
    {
        return $this->customer !== null;
    }

    /**
     * Wait on the given checkout until Paddle confirms what came of it.
     */
    public function recordPendingCheckout(?string $checkoutId): void
    {
        $this->customer?->forceFill(['pending_checkout_id' => $checkoutId])->save();
    }

    /**
     * The Paddle customer ID for the billable.
     */
    public function paddleId(): ?string
    {
        return $this->customer?->paddle_id;
    }
}
