<?php

use BillKit\BillKit;

beforeEach(function () {
    $this->user = $this->createBillableUser();
});

it('creates a checkout session for the requested plan', function () {
    $this->actingAs($this->user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])
        ->assertOk()
        ->assertJsonPath('checkout.customer.id', 'ctm_test_1')
        ->assertJsonPath('checkout.items.0.priceId', 'pri_pro_monthly')
        ->assertJsonPath('checkout.items.0.quantity', 1)
        ->assertJsonPath('checkout.settings.displayMode', 'overlay');
});

it('creates a checkout session with the requested seat quantity', function () {
    $this->billPerSeat();

    $this->actingAs($this->user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'yearly',
        'seats' => 5,
    ])
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_pro_yearly')
        ->assertJsonPath('checkout.items.0.quantity', 5);
});

it('rejects subscribing to an inactive plan', function () {
    $this->actingAs($this->user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Enigma',
        'interval' => 'monthly',
    ])->assertStatus(422);
});

it('rejects an invalid billing interval', function () {
    $this->actingAs($this->user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'weekly',
    ])->assertStatus(422);
});

it('rejects new subscriptions when already subscribed', function () {
    $this->createSubscription($this->user);

    $this->actingAs($this->user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])
        ->assertStatus(409)
        ->assertJsonPath('message', 'You are already subscribed.');
});
