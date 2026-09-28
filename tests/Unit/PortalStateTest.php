<?php

use BillKit\Enums\PortalState;
use Laravel\Paddle\Subscription;

function subscriptionWith(array $attributes = []): Subscription
{
    return new Subscription(array_merge([
        'type' => Subscription::DEFAULT_TYPE,
        'paddle_id' => 'sub_test',
        'status' => Subscription::STATUS_ACTIVE,
    ], $attributes));
}

it('has no state without a subscription or a checkout', function () {
    expect(PortalState::for(null))->toBe(PortalState::None);
});

it('is pending while a completed checkout waits on its webhook', function () {
    expect(PortalState::for(null, hasPendingCheckout: true))->toBe(PortalState::Pending);
});

it('is active for a subscription in good standing', function () {
    expect(PortalState::for(subscriptionWith()))->toBe(PortalState::Active);
});

it('is trialing while the trial has not ended', function () {
    $subscription = subscriptionWith([
        'status' => Subscription::STATUS_TRIALING,
        'trial_ends_at' => now()->addWeek(),
    ]);

    expect(PortalState::for($subscription))->toBe(PortalState::Trialing);
});

it('is past due when a payment has failed', function () {
    expect(PortalState::for(subscriptionWith(['status' => Subscription::STATUS_PAST_DUE])))
        ->toBe(PortalState::PastDue);
});

it('is paused when the subscription is paused', function () {
    $subscription = subscriptionWith([
        'status' => Subscription::STATUS_PAUSED,
        'paused_at' => now()->subDay(),
    ]);

    expect(PortalState::for($subscription))->toBe(PortalState::Paused);
});

it('is on grace period after a cancelation that has not taken effect', function () {
    $subscription = subscriptionWith(['ends_at' => now()->addWeek()]);

    expect(PortalState::for($subscription))->toBe(PortalState::OnGracePeriod);
});

it('prefers the grace period over a pending checkout', function () {
    $subscription = subscriptionWith(['ends_at' => now()->addWeek()]);

    expect(PortalState::for($subscription, hasPendingCheckout: true))
        ->toBe(PortalState::OnGracePeriod);
});

it('knows which states mean the customer is in good standing', function () {
    expect(PortalState::Active->isActive())->toBeTrue()
        ->and(PortalState::Trialing->isActive())->toBeTrue()
        ->and(PortalState::OnGracePeriod->isActive())->toBeTrue()
        ->and(PortalState::PastDue->isActive())->toBeFalse()
        ->and(PortalState::None->isActive())->toBeFalse();
});
