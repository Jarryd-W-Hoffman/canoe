<?php

use BillKit\BillKit;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/**
 * A customer may pause instead of cancelling, if the application offers it.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();
});

function pause($test)
{
    return $test->actingAs($test->user)->putJson('/'.BillKit::path().'/subscription/pause');
}

it('does not let a customer pause unless the application offers it', function () {
    $this->createSubscription($this->user);

    pause($this)->assertStatus(422)->assertJsonPath('message', 'Pausing a subscription is not available.');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/pause'));
});

it('treats a pause setting it does not know as off', function () {
    config(['billkit.pausing' => 'sometimes']);

    $this->createSubscription($this->user);

    pause($this)->assertStatus(422);
});

it('pauses at the end of the period the customer paid for', function () {
    config(['billkit.pausing' => 'end_of_period']);

    $subscription = $this->createSubscription($this->user);

    pause($this)->assertOk();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/pause') && $request['effective_from'] === 'next_billing_period');

    // Still running, and billing, until the pause takes effect.
    expect($subscription->fresh()->onPausedGracePeriod())->toBeTrue()
        ->and($subscription->fresh()->paused())->toBeFalse()
        ->and(portalPayload($this->actingAs($this->user)->get('/billing'))['state'])->toBe('onPausedGracePeriod');
});

it('pauses on the spot when the application says so', function () {
    config(['billkit.pausing' => 'immediately']);

    $subscription = $this->createSubscription($this->user);

    pause($this)->assertOk();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/pause') && $request['effective_from'] === 'immediately');

    expect($subscription->fresh()->paused())->toBeTrue();
});

it('lets a customer on a trial pause', function () {
    config(['billkit.pausing' => 'end_of_period']);

    $this->createSubscription($this->user, overrides: ['status' => 'trialing', 'trial_ends_at' => now()->addDays(5)]);

    pause($this)->assertOk();
});

it('calls off a pause that has not taken effect', function () {
    config(['billkit.pausing' => 'end_of_period']);

    $subscription = $this->createSubscription($this->user);

    pause($this)->assertOk();

    $this->actingAs($this->user)->putJson('/'.BillKit::path().'/subscription/resume')->assertOk();

    expect($subscription->fresh()->onPausedGracePeriod())->toBeFalse();
});

it('refuses to pause what cannot be paused', function (array $overrides, string $message) {
    config(['billkit.pausing' => 'end_of_period']);

    $this->createSubscription($this->user, overrides: $overrides);

    pause($this)->assertStatus(409)->assertJsonPath('message', $message);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/pause'));
})->with([
    'a paused subscription' => [['status' => 'paused', 'paused_at' => now()->subDay()], 'Your subscription is already paused, or set to pause.'],
    'one already set to pause' => [['paused_at' => now()->addWeek()], 'Your subscription is already paused, or set to pause.'],
    'one whose payment failed' => [['status' => 'past_due'], 'Your last payment did not go through. Update your payment method before pausing.'],
    'one set to cancel' => [['ends_at' => now()->addWeek()], 'Your subscription is set to cancel. Resume it before pausing.'],
    'a canceled subscription' => [['status' => 'canceled', 'ends_at' => now()->subDay()], 'You do not have an active subscription to pause.'],
]);

it('refuses to pause with nothing to pause', function () {
    config(['billkit.pausing' => 'end_of_period']);

    pause($this)->assertStatus(409)->assertJsonPath('message', 'You do not have an active subscription to pause.');
});

it('tells the portal whether it may offer a pause', function () {
    config(['billkit.pausing' => 'immediately']);

    $payload = portalPayload($this->actingAs($this->user)->get('/billing'));

    expect($payload['pausing'])->toBe('immediately')
        ->and($payload['routes']['pause'])->toEndWith('/subscription/pause');
});

it('tells a paused customer turned away by the middleware that they are paused', function () {
    Route::middleware(['web', 'subscribed'])->get('/protected', fn () => 'ok');

    $this->createSubscription($this->user, overrides: ['status' => 'paused', 'paused_at' => now()->subDay()]);

    $this->actingAs($this->user)->getJson('/protected')
        ->assertStatus(402)
        ->assertJsonPath('reason', 'paused');
});
