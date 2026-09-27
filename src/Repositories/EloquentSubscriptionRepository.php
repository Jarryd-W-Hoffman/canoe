<?php

namespace Payable\Repositories;

use Illuminate\Support\Collection;
use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\SubscriptionRepository;
use Payable\Enums\SubscriptionStatus;

class EloquentSubscriptionRepository implements SubscriptionRepository
{
    public function for(Billable $billable): ?Subscription
    {
        return $billable->subscription();
    }

    public function hasEverSubscribed(Billable $billable): bool
    {
        return $billable->subscriptions()->exists();
    }

    /**
     * @return Collection<int, Subscription>
     */
    public function othersStillBilling(Billable $billable, Subscription $subscription): Collection
    {
        return $billable->subscriptions()
            ->whereKeyNot($subscription->getKey())
            ->whereIn('status', SubscriptionStatus::live())
            ->get();
    }
}
