<?php

use BillKit\BillKit;
use Illuminate\Support\Facades\Http;

it('cancels an active subscription at the end of the billing period', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/cancel')->assertOk();

    expect($user->subscription()->onGracePeriod())->toBeTrue()
        ->and($user->subscription()->ends_at)->not->toBeNull();
});

it('cancels a trialing subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/cancel')->assertOk();

    expect($user->subscription()->onTrial())->toBeFalse()
        ->and($user->subscription()->onGracePeriod())->toBeTrue();
});

it('rejects canceling when there is no active subscription', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/cancel')
        ->assertStatus(409);
});

it('rejects canceling a subscription already scheduled for cancellation', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', ['ends_at' => now()->addDays(10)]);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/cancel')
        ->assertStatus(409);
});

it('rejects canceling a paused subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', ['status' => 'paused']);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/cancel')
        ->assertStatus(409)
        ->assertJsonPath('message', 'A paused subscription cannot be canceled at the end of its billing period.');
});

it('resumes a subscription that was scheduled for cancellation', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', ['ends_at' => now()->addDays(10)]);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/resume')->assertOk();

    expect($user->subscription()->ends_at)->toBeNull();
});

it('rejects resuming a subscription that is not on grace period', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/resume')
        ->assertStatus(409);
});

it('tells the customer when Paddle cannot be reached, rather than failing outright', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->fakePaddleWith([
        'sandbox-api.paddle.com/subscriptions/*/cancel' => Http::failedConnection(),
    ]);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription/cancel')
        ->assertStatus(502)
        ->assertJsonPath('message', 'We are unable to cancel your subscription right now.');

    expect($user->fresh()->subscription()->onGracePeriod())->toBeFalse();
});
