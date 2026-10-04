<?php

namespace BillKit\Contracts\Services;

use BillKit\Contracts\Billable;
use BillKit\Enums\CancellationTiming;
use BillKit\Exceptions\BillingException;
use BillKit\Plans\PlanOffering;

/**
 * The subscription operations the billing portal offers a customer.
 */
interface SubscriptionService
{
    /**
     * Determine if the billable currently holds a valid subscription.
     */
    public function isSubscribed(Billable $billable): bool;

    /**
     * Determine if the billable's latest renewal payment failed and Paddle
     * is retrying it, which is not the same as not being subscribed.
     */
    public function isPastDue(Billable $billable): bool;

    /**
     * Determine if the billable's subscription is paused. One only set to
     * pause is still running until the pause takes effect.
     */
    public function isPaused(Billable $billable): bool;

    /**
     * Determine if the billable is entitled to a plan's free trial.
     *
     * A trial is for a customer's first subscription only. Anyone who has
     * held one before — trialing, paid, or since canceled — pays from the
     * start, so ending a subscription can never be used to earn another.
     * No one is eligible when the billable's configuration turns trials off.
     */
    public function eligibleForTrial(Billable $billable): bool;

    /**
     * Open a checkout for a billable's first subscription.
     *
     * @return array<string, mixed> The Paddle.js checkout configuration.
     *
     * @throws BillingException
     */
    public function subscribe(Billable $billable, PlanOffering $offering, int $seats = 1): array;

    /**
     * Move an existing subscription onto a different plan, interval or seat
     * count, billing the difference according to the configured proration.
     *
     * @throws BillingException
     */
    public function changePlan(Billable $billable, PlanOffering $offering, ?int $seats = null): void;

    /**
     * Cancel the billable's subscription, either when its billing period
     * ends or on the spot.
     *
     * Passing no timing uses whichever the configured policy defaults to.
     *
     * @throws BillingException
     */
    public function cancel(Billable $billable, ?CancellationTiming $timing = null): void;

    /**
     * Pause the billable's subscription, now or when its billing period
     * ends, as the configured pause policy says.
     *
     * @throws BillingException
     */
    public function pause(Billable $billable): void;

    /**
     * Call off a cancellation or pause that has not yet taken effect, or
     * start a paused subscription again.
     *
     * @throws BillingException
     */
    public function resume(Billable $billable): void;

    /**
     * Settle a billable onto a newly confirmed BillKit subscription,
     * cancelling any other BillKit subscription still billing it. A
     * subscription of another type is left alone.
     */
    public function settleOnNewSubscription(Billable $billable, \Laravel\Paddle\Subscription $subscription): void;
}
