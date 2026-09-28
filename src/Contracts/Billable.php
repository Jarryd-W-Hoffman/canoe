<?php

namespace BillKit\Contracts;

use BillKit\Plans\PlanInventory;
use BillKit\Plans\PlanOffering;

/**
 * A model BillKit can bill.
 *
 * An implementation is an Eloquent model using the BillKit\HasBilling
 * trait, which brings both Cashier's billing behaviour and the plan
 * awareness declared here. The annotations below describe what the trait
 * inherits from Cashier, so that code holding a billable can rely on all
 * of it.
 *
 *
 * @method int|string getKey()
 * @method \Laravel\Paddle\Customer createAsCustomer(array<string, mixed> $options = [])
 * @method bool subscribed(string $type = 'default')
 * @method \Laravel\Paddle\Subscription|null subscription(string $type = 'default')
 * @method \Illuminate\Database\Eloquent\Relations\MorphMany<\Laravel\Paddle\Subscription, \Illuminate\Database\Eloquent\Model> subscriptions()
 * @method \Illuminate\Database\Eloquent\Relations\MorphMany<\Laravel\Paddle\Transaction, \Illuminate\Database\Eloquent\Model> transactions()
 * @method \Illuminate\Support\Collection<int, \Laravel\Paddle\PricePreview> previewPrices(array<int, string> $items, array<string, mixed> $options = [])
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
     * Determine if the billable is billed per seat on its current plan, or,
     * without one, by default.
     */
    public function chargePerSeat(): bool;

    /**
     * Determine if the billable's latest renewal payment failed and Paddle
     * is retrying it.
     */
    public function isPastDue(): bool;

    /**
     * The checkout the billable has completed but not yet had confirmed.
     */
    public function pendingCheckoutId(): ?string;

    /**
     * The Paddle customer record billing this model, if it has one.
     */
    public function paddleCustomer(): ?\Laravel\Paddle\Customer;

    /**
     * The Paddle customer ID for the billable.
     */
    public function paddleId(): ?string;
}
