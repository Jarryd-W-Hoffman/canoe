<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('subscribed')->get('/protected', fn () => 'ok');
});

it('redirects unsubscribed visitors to the billing portal', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->get('/protected')
        ->assertRedirect('/billing');
});

it('returns a 402 response for unsubscribed JSON requests', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->getJson('/protected')
        ->assertStatus(402)
        ->assertJsonPath('message', 'You are not subscribed.');
});

it('allows subscribed users through the middleware', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->get('/protected')->assertOk();
});
