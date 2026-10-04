<?php

use Canoe\Canoe;
use Canoe\CanoeServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Every change a customer makes is a call to Paddle, and a payment method
 * update creates a Paddle transaction each time, so the portal's endpoints
 * are throttled per customer.
 */
function canoeUrl(string $path): string
{
    return '/'.Canoe::path().'/'.$path;
}

it('throttles billing changes to ten a minute', function () {
    $user = $this->createBillableUser();

    // Nothing to resume, so each is refused as a conflict — but each
    // still counts against the limit.
    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->putJson(canoeUrl('subscription/resume'))->assertStatus(409);
    }

    $this->actingAs($user)->putJson(canoeUrl('subscription/resume'))->assertStatus(429);
});

it('counts each customer separately', function () {
    $first = $this->createBillableUser();
    $second = $this->createBillableUser(['email' => 'second@example.com']);

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($first)->putJson(canoeUrl('subscription/resume'));
    }

    $this->actingAs($first)->putJson(canoeUrl('subscription/resume'))->assertStatus(429);
    $this->actingAs($second)->putJson(canoeUrl('subscription/resume'))->assertStatus(409);
});

it('allows the status endpoint enough for the portal to poll', function () {
    $user = $this->createBillableUser();

    // The portal polls up to twenty times a minute while it waits on a
    // webhook, so the status endpoint has a limit of its own.
    foreach (range(1, 60) as $attempt) {
        $this->actingAs($user)->getJson(canoeUrl('status'))->assertOk();
    }

    $this->actingAs($user)->getJson(canoeUrl('status'))->assertStatus(429);
});

it('leaves a limit the application has defined in place', function () {
    RateLimiter::for('canoe', fn () => Limit::perMinute(2));

    // Run Canoe's registration as it runs at boot, now that the
    // application's own limit exists; it must not replace it.
    $provider = new CanoeServiceProvider(app());

    (fn () => $this->registerRateLimiters())->call($provider);

    $user = $this->createBillableUser();

    $this->actingAs($user)->putJson(canoeUrl('subscription/resume'))->assertStatus(409);
    $this->actingAs($user)->putJson(canoeUrl('subscription/resume'))->assertStatus(409);
    $this->actingAs($user)->putJson(canoeUrl('subscription/resume'))->assertStatus(429);
});
