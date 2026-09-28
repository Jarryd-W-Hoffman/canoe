<?php

use Illuminate\Support\Facades\Route;
use Laravel\Paddle\Cashier;

beforeEach(function () {
    Route::middleware(['web', 'subscribed'])->get('/protected', fn () => 'ok');
    Route::middleware(['web', 'subscribed.strict'])->get('/premium', fn () => 'ok');
});

/**
 * A subscription whose latest renewal payment failed, which Paddle is
 * retrying while it decides whether to cancel or pause it.
 */
function pastDue($user)
{
    return test()->createSubscription($user, overrides: ['status' => 'past_due']);
}

it('redirects unsubscribed visitors to their billing portal', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->get('/protected')
        ->assertRedirect('/billing/user/'.$user->getKey())
        ->assertSessionHas('billkit_error', 'You are not subscribed.');
});

it('returns a 402 response for unsubscribed JSON requests', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->getJson('/protected')
        ->assertStatus(402)
        ->assertJsonPath('message', 'You are not subscribed.')
        ->assertJsonPath('reason', 'not_subscribed');
});

it('allows subscribed users through the middleware', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->get('/protected')->assertOk();
});

it('allows a customer on a trial through', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, overrides: ['status' => 'trialing', 'trial_ends_at' => now()->addDays(5)]);

    $this->actingAs($user)->get('/protected')->assertOk();
});

it('sends a customer whose payment failed to billing to fix it', function () {
    $user = $this->createBillableUser();

    pastDue($user);

    $this->actingAs($user)->get('/protected')
        ->assertRedirect('/billing/user/'.$user->getKey())
        ->assertSessionHas('billkit_error', "Your last payment didn't go through. Update your payment method to keep using this.");
});

it('tells a JSON client the payment failed, not that there is no subscription', function () {
    $user = $this->createBillableUser();

    pastDue($user);

    $this->actingAs($user)->getJson('/protected')
        ->assertStatus(402)
        ->assertJsonPath('reason', 'past_due');
});

it('keeps a past-due customer\'s access while Paddle retries, when the application allows it', function () {
    config(['billkit.past_due_access' => true]);

    $user = $this->createBillableUser();

    pastDue($user);

    $this->actingAs($user)->get('/protected')->assertOk();
});

it('holds the strict routes back from a past-due customer even then', function () {
    config(['billkit.past_due_access' => true]);

    $user = $this->createBillableUser();

    pastDue($user);

    $this->actingAs($user)->get('/premium')
        ->assertRedirect('/billing/user/'.$user->getKey());
});

it('lets a paying customer through the strict routes', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->get('/premium')->assertOk();
});

it('decides about past-due customers itself, whatever Cashier is set to', function () {
    // Cashier's own switch treats past-due subscriptions as active for the
    // whole application; the middleware's answer must not change with it.
    Cashier::keepPastDueSubscriptionsActive();

    try {
        $user = $this->createBillableUser();

        pastDue($user);

        $this->actingAs($user)->get('/protected')
            ->assertRedirect('/billing/user/'.$user->getKey());
    } finally {
        Cashier::$deactivatePastDue = true;
    }
});

it('reports whether the billable is past due', function () {
    $user = $this->createBillableUser();

    expect($user->isPastDue())->toBeFalse();

    pastDue($user);

    expect($user->fresh()->isPastDue())->toBeTrue();
});
