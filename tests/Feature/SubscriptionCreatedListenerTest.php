<?php

use Illuminate\Support\Facades\Event;
use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Subscription;

it('clears the pending checkout id when a subscription is created', function () {
    $user = $this->createBillableUser();

    $user->customer->forceFill(['pending_checkout_id' => 'chk_123'])->save();

    $subscription = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $subscription, []));

    expect($user->customer->fresh()->pending_checkout_id)->toBeNull();
});

it('cancels sibling active subscriptions when a new one is created', function () {
    $user = $this->createBillableUser();

    $sibling = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_sibling']);

    $created = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $created, []));

    expect($sibling->fresh()->onGracePeriod())->toBeTrue()
        ->and($sibling->fresh()->ends_at)->not->toBeNull();
});