<?php

use BillKit\BillKit;

/**
 * Whether a customer may end a subscription on the spot is a decision
 * about the business, so the portal only offers what the configured
 * policy permits — and the server enforces that rather than trusting the
 * portal to have hidden the option.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();
});

function cancelWith($test, ?string $timing = null)
{
    return $test->actingAs($test->user)->putJson(
        '/'.BillKit::path().'/subscription/cancel',
        $timing ? ['timing' => $timing] : [],
    );
}

it('cancels at the end of the period by default', function () {
    $this->createSubscription($this->user);

    cancelWith($this)->assertOk();

    $subscription = $this->user->subscription()->fresh();

    expect($subscription->status)->toBe('active')
        ->and($subscription->onGracePeriod())->toBeTrue();
});

it('refuses an immediate cancellation the policy does not offer', function () {
    config(['billkit.cancellation' => 'end_of_period']);

    $this->createSubscription($this->user);

    cancelWith($this, 'immediately')->assertStatus(422);

    expect($this->user->subscription()->fresh()->status)->toBe('active');
});

it('cancels on the spot when the policy allows it', function () {
    config(['billkit.cancellation' => 'immediately']);

    $this->createSubscription($this->user);

    cancelWith($this)->assertOk();

    expect($this->user->subscription()->fresh()->status)->toBe('canceled');
});

it('lets the customer choose when the policy asks them', function () {
    config(['billkit.cancellation' => 'customer_choice']);

    $this->createSubscription($this->user);

    cancelWith($this, 'immediately')->assertOk();

    expect($this->user->subscription()->fresh()->status)->toBe('canceled');
});

it('still honours an end of period choice', function () {
    config(['billkit.cancellation' => 'customer_choice']);

    $this->createSubscription($this->user);

    cancelWith($this, 'end_of_period')->assertOk();

    expect($this->user->subscription()->fresh()->status)->toBe('active');
});

it('ends a subscription already scheduled to cancel', function () {
    config(['billkit.cancellation' => 'customer_choice']);

    $this->createSubscription($this->user, overrides: ['ends_at' => now()->addWeek()]);

    // Scheduling it again is refused, but ending it now is the point.
    cancelWith($this, 'end_of_period')->assertStatus(409);

    cancelWith($this, 'immediately')->assertOk();

    expect($this->user->subscription()->fresh()->status)->toBe('canceled');
});

it('ends a paused subscription', function () {
    config(['billkit.cancellation' => 'customer_choice']);

    $this->createSubscription($this->user, overrides: ['status' => 'paused']);

    cancelWith($this, 'end_of_period')->assertStatus(409);

    cancelWith($this, 'immediately')->assertOk();

    expect($this->user->subscription()->fresh()->status)->toBe('canceled');
});

it('has nothing to cancel without a subscription', function () {
    config(['billkit.cancellation' => 'immediately']);

    cancelWith($this)->assertStatus(409)
        ->assertJsonPath('message', 'You do not have an active subscription to cancel.');
});

it('tells the portal which cancellation options to offer', function () {
    config(['billkit.cancellation' => 'customer_choice']);

    $this->createSubscription($this->user);

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['cancellation']['policy'])->toBe('customer_choice')
        ->and($payload['cancellation']['timings'])->toBe(['end_of_period', 'immediately']);
});

it('offers only the end of the period by default', function () {
    $this->createSubscription($this->user);

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['cancellation']['timings'])->toBe(['end_of_period']);
});

it('lets a customer resubscribe after cancelling on the spot', function () {
    config(['billkit.cancellation' => 'immediately']);

    $this->createSubscription($this->user);

    cancelWith($this)->assertOk();

    $this->actingAs($this->user)->postJson('/billing/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertOk();
});
