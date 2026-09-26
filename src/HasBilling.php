<?php

namespace Payable;

use Laravel\Paddle\Billable as CashierBillable;
use Laravel\Paddle\Customer;
use Laravel\Paddle\SubscriptionItem;
use Payable\Enums\SubscriptionStatus;
use Payable\Plans\PlanInventory;
use Payable\Plans\PlanOffering;

/**
 * Gives a model everything Payable needs to bill it.
 *
 * This trait supplies every method the Payable\Contracts\Billable
 * contract requires, but PHP cannot infer that, so a model using it must
 * also declare `implements \Payable\Contracts\Billable`.
 */
trait HasBilling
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
     *
     * A paused subscription is not "subscribed" as far as Cashier is
     * concerned, but the customer is still on a plan and the portal has to
     * say which one. A cancelled subscription is genuinely over, so it
     * reports nothing.
     */
    public function currentOffering(): ?PlanOffering
    {
        return SubscriptionStatus::isLiveSubscription($this->subscription())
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
     * The Paddle customer record billing this model, if it has one.
     */
    public function paddleCustomer(): ?Customer
    {
        return $this->customer;
    }

    /**
     * The Paddle customer ID for the billable.
     */
    public function paddleId(): ?string
    {
        return $this->customer?->paddle_id;
    }
}
