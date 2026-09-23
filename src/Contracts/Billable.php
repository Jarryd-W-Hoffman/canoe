<?php

namespace Payable\Contracts;

use Payable\Plans\PlanInventory;
use Payable\Plans\PlanOffering;

/**
 * A model Payable can bill.
 *
 * An implementation is an Eloquent model using the Payable\Billable
 * trait, which brings both Cashier's billing behaviour and the plan
 * awareness declared here. The annotations below describe what the trait
 * inherits from Cashier, so that code holding a billable can rely on all
 * of it.
 *
 *
 * @method int|string getKey()
 * @method \Laravel\Paddle\Customer createAsCustomer(array $options = [])
 * @method bool subscribed(string $type = 'default')
 * @method \Laravel\Paddle\Subscription|null subscription(string $type = 'default')
 * @method \Illuminate\Database\Eloquent\Relations\MorphMany<\Laravel\Paddle\Subscription, \Illuminate\Database\Eloquent\Model> subscriptions()
 * @method \Illuminate\Database\Eloquent\Relations\MorphMany<\Laravel\Paddle\Transaction, \Illuminate\Database\Eloquent\Model> transactions()
 * @method \Illuminate\Support\Collection previewPrices(array $items, array $options = [])
 */
interface Billable
{
    /**
     * The plan and interval the billable is currently subscribed to.
     */
    public function currentOffering(): ?PlanOffering;

    /**
     * The plans this billable may subscribe to.
     */
    public function planInventory(): PlanInventory;

    /**
     * The Paddle price the billable's subscription is billed under.
     */
    public function currentPriceId(): ?string;

    /**
     * The number of seats currently subscribed.
     */
    public function seatCount(): int;

    /**
     * The label used when billing per seat.
     */
    public function seatName(): string;

    /**
     * Determine if the billable is billed per seat.
     */
    public function chargePerSeat(): bool;

    /**
     * The checkout the billable has completed but not yet had confirmed.
     */
    public function pendingCheckoutId(): ?string;

    /**
     * The Paddle customer ID for the billable.
     */
    public function paddleId(): ?string;

    /**
     * Determine if the billable has a Paddle customer to bill.
     */
    public function hasBillingProfile(): bool;

    /**
     * Wait on the given checkout until Paddle confirms what came of it.
     */
    public function recordPendingCheckout(?string $checkoutId): void;
}
