<?php

namespace Payable\Enums;

use Laravel\Paddle\Subscription;

enum PortalState: string
{
    case None = 'none';
    case Pending = 'pending';
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Paused = 'paused';
    case OnGracePeriod = 'onGracePeriod';

    /**
     * Determine the portal state of a subscription.
     *
     * A billable without a subscription is still "pending" while a checkout
     * it has completed waits on the subscription webhook.
     */
    public static function for(?Subscription $subscription, bool $hasPendingCheckout = false): self
    {
        return match (true) {
            $subscription?->onGracePeriod() => self::OnGracePeriod,
            $subscription?->paused() => self::Paused,
            $subscription?->onTrial() => self::Trialing,
            $subscription?->pastDue() => self::PastDue,
            $subscription?->valid() => self::Active,
            $hasPendingCheckout => self::Pending,
            default => self::None,
        };
    }

    /**
     * Determine if the subscription is in good standing.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Active, self::Trialing, self::OnGracePeriod], true);
    }
}
