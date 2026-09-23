<?php

namespace Payable\Contracts\Repositories;

use Illuminate\Support\Collection;
use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;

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
     * Every other subscription still billing the billable.
     *
     * @return Collection<int, Subscription>
     */
    public function othersStillBilling(Billable $billable, Subscription $subscription): Collection;
}
