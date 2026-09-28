<?php

/**
 * Cashier does not count a paused subscription as valid, so subscribed()
 * reports false for one. The portal used to take that at face value and
 * offer a paused customer a brand new subscription, which would have left
 * two subscriptions at Paddle for one customer.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();
});

function pauseSubscription($user): void
{
    $user->subscription()->forceFill([
        'status' => 'paused',
        'paused_at' => now()->subDay(),
    ])->save();
}

it('still knows which plan a paused customer is on', function () {
    $this->createSubscription($this->user, 'pri_pro_monthly');

    pauseSubscription($this->user);

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['state'])->toBe('paused')
        ->and($payload['currentPlan']['name'])->toBe('Pro');
});

it('refuses to sell a second subscription to a paused customer', function () {
    $this->createSubscription($this->user);

    pauseSubscription($this->user);

    $this->actingAs($this->user)->postJson('/billing/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertStatus(409)->assertJsonPath('message', 'You are already subscribed.');
});

it('resumes a paused subscription', function () {
    $this->createSubscription($this->user);

    pauseSubscription($this->user);

    $this->actingAs($this->user)->putJson('/billing/subscription/resume')->assertOk();

    expect($this->user->subscription()->fresh()->paused())->toBeFalse();
});

it('resumes a subscription that is only scheduled to pause', function () {
    $this->createSubscription($this->user);

    $this->user->subscription()->forceFill(['paused_at' => now()->addWeek()])->save();

    $this->actingAs($this->user)->putJson('/billing/subscription/resume')->assertOk();
});

it('still resumes a subscription scheduled to cancel', function () {
    $this->createSubscription($this->user, overrides: ['ends_at' => now()->addWeek()]);

    $this->actingAs($this->user)->putJson('/billing/subscription/resume')->assertOk();
});

it('has nothing to resume on a healthy subscription', function () {
    $this->createSubscription($this->user);

    $this->actingAs($this->user)->putJson('/billing/subscription/resume')
        ->assertStatus(409)
        ->assertJsonPath('message', 'There is nothing to resume: your subscription is running as normal.');
});

it('forgets the plan once the subscription is truly cancelled', function () {
    $this->createSubscription($this->user, overrides: ['status' => 'canceled']);

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['currentPlan'])->toBeNull()
        ->and($payload['state'])->toBe('none');
});

it('lets a cancelled customer subscribe again', function () {
    $this->createSubscription($this->user, overrides: ['status' => 'canceled']);

    $this->actingAs($this->user)->postJson('/billing/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertOk();
});

it('cleans up a paused subscription left beside a new one', function () {
    $paused = $this->createSubscription($this->user);

    $paused->forceFill(['status' => 'paused', 'paused_at' => now()->subDay()])->save();

    $fresh = $this->createSubscription($this->user, overrides: ['paddle_id' => 'sub_new']);

    Laravel\Paddle\Events\SubscriptionCreated::dispatch($this->user, $fresh, []);

    // The listener reaches for every subscription that still belongs to the
    // customer, paused ones included.
    expect($paused->fresh()->ends_at)->not->toBeNull();
});
