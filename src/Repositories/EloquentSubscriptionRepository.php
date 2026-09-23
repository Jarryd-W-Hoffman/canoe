<?php

namespace Payable\Repositories;

use Illuminate\Support\Collection;
use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\SubscriptionRepository;

class EloquentSubscriptionRepository implements SubscriptionRepository
{
    /**
     * The statuses under which a subscription is still being billed.
     */
    protected const BILLING_STATUSES = [
        Subscription::STATUS_ACTIVE,
        Subscription::STATUS_TRIALING,
        Subscription::STATUS_PAST_DUE,
    ];

    public function for(Billable $billable): ?Subscription
    {
        return $billable->subscription();
    }

    /**
     * @return Collection<int, Subscription>
     */
    public function othersStillBilling(Billable $billable, Subscription $subscription): Collection
    {
        return $billable->subscriptions()
            ->whereKeyNot($subscription->getKey())
            ->whereIn('status', static::BILLING_STATUSES)
            ->get();
    }
}
