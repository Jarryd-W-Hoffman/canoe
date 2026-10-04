<?php

namespace Canoe\Repositories;

use Canoe\Contracts\Billable;
use Canoe\Contracts\Repositories\SubscriptionRepository;
use Canoe\Enums\SubscriptionStatus;
use Illuminate\Support\Collection;
use Laravel\Paddle\Payment;
use Laravel\Paddle\Subscription;

class EloquentSubscriptionRepository implements SubscriptionRepository
{
    public function for(Billable $billable): ?Subscription
    {
        return $billable->subscription();
    }

    public function lastPayment(Subscription $subscription): ?Payment
    {
        return $subscription->lastPayment();
    }

    public function hasEverSubscribed(Billable $billable): bool
    {
        return $billable->subscriptions()
            ->where('type', Subscription::DEFAULT_TYPE)
            ->exists();
    }

    /**
     * @return Collection<int, Subscription>
     */
    public function othersStillBilling(Billable $billable, Subscription $subscription): Collection
    {
        return $billable->subscriptions()
            ->whereKeyNot($subscription->getKey())
            ->where('type', $subscription->type)
            ->whereIn('status', SubscriptionStatus::live())
            ->get();
    }
}
