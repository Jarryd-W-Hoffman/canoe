<?php

use Payable\Payable;

it('requires an active subscription to change plans', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertStatus(422);
});

it('swaps the subscription to the requested plan', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertOk();

    $this->assertSame('pri_pro_monthly', $user->fresh()->subscription()->items->first()->price_id);
});

it('stores the seat quantity when swapping to a plan', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
        'seats' => 3,
    ])->assertOk();

    $this->assertSame(3, (int) $user->fresh()->subscription()->items->first()->quantity);
    $this->assertSame('pri_pro_monthly', $user->fresh()->subscription()->items->first()->price_id);
});

it('rejects swapping to the current plan and interval', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
    ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'You are already subscribed to this plan.');
});

it('rejects an invalid plan when swapping', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription', [
        'plan' => 'Enigma',
        'interval' => 'monthly',
    ])->assertStatus(422);
});
