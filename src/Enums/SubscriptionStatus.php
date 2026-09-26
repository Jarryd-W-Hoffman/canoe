<?php

namespace Payable\Enums;

use Laravel\Paddle\Subscription;

/**
 * The statuses Paddle gives a subscription.
 *
 * @link https://developer.paddle.com/api-reference/subscriptions/overview
 */
enum SubscriptionStatus: string
{
    case Active = 'active';
    case Trialing = 'trialing';
    case PastDue = 'past_due';
    case Paused = 'paused';
    case Canceled = 'canceled';

    public static function of(?Subscription $subscription): ?self
    {
        return $subscription ? self::tryFrom((string) $subscription->status) : null;
    }

    /**
     * The statuses under which a subscription is still the customer's own.
     *
     * A paused subscription bills nothing, but it has not gone away: the
     * customer still holds it, it still occupies their billing, and they
     * must not be sold a second one alongside it.
     *
     * @return array<int, string>
     */
    public static function live(): array
    {
        return array_map(
            fn (self $status) => $status->value,
            [self::Active, self::Trialing, self::PastDue, self::Paused],
        );
    }

    /**
     * Determine if the subscription still belongs to the customer.
     */
    public function isLive(): bool
    {
        return in_array($this->value, self::live(), true);
    }

    /**
     * Determine if the given subscription still belongs to the customer.
     */
    public static function isLiveSubscription(?Subscription $subscription): bool
    {
        return self::of($subscription)?->isLive() ?? false;
    }
}
