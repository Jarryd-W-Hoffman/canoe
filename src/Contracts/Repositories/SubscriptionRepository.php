<?php

namespace BillKit\Contracts\Repositories;

use BillKit\Contracts\Billable;
use Illuminate\Support\Collection;
use Laravel\Paddle\Subscription;

/**
 * Access to the subscriptions Cashier keeps for a billable.
 */
interface SubscriptionRepository
{
    /**
     * The billable's current subscription, whatever state it is in.
     */
    public function for(Billable $billable): ?Subscription;

    /**
     * Determine if the billable has ever held a subscription, including one
     * that has since been canceled.
     */
    public function hasEverSubscribed(Billable $billable): bool;

    /**
     * Every other subscription still billing the billable.
     *
     * @return Collection<int, Subscription>
     */
    public function othersStillBilling(Billable $billable, Subscription $subscription): Collection;
}
