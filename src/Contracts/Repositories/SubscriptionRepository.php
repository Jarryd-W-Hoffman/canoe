<?php

namespace BillKit\Contracts\Repositories;

use BillKit\Contracts\Billable;
use Illuminate\Support\Collection;
use Laravel\Paddle\Payment;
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
     * The subscription's most recent payment, from the transactions Cashier
     * has recorded.
     */
    public function lastPayment(Subscription $subscription): ?Payment;

    /**
     * Determine if the billable has ever held a BillKit subscription,
     * including one that has since been canceled. A subscription the
     * application sold under a type of its own does not count.
     */
    public function hasEverSubscribed(Billable $billable): bool;

    /**
     * Every other subscription of the same type still billing the billable.
     *
     * @return Collection<int, Subscription>
     */
    public function othersStillBilling(Billable $billable, Subscription $subscription): Collection;
}
