<?php

use BillKit\BillKit;

/**
 * A pending checkout is cleared by a Paddle webhook. When one is lost —
 * or, in local development, never deliverable at all — the customer would
 * be left watching a spinner on every page load with no way out, so the
 * wait expires.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();

    // Only a customer who has been through a checkout can be waiting on one.
    $this->createCustomer($this->user);
});

function waitOnCheckout($user, ?string $at = 'now'): void
{
    $user->customer->forceFill([
        'pending_checkout_id' => 'chk_123',
        'pending_checkout_at' => $at === 'now' ? now() : $at,
    ])->save();
}

it('waits on a checkout Paddle has only just been told about', function () {
    waitOnCheckout($this->user);

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalPayload($response)['state'])->toBe('pending')
        ->and(portalPayload($response)['pendingCheckoutId'])->toBe('chk_123');
});

it('gives up on a checkout no webhook ever confirmed', function () {
    config(['billkit.pending_checkout_ttl' => 600]);

    waitOnCheckout($this->user, now()->subMinutes(11)->toDateTimeString());

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalPayload($response)['state'])->toBe('none')
        ->and(portalPayload($response)['pendingCheckoutId'])->toBeNull();
});

it('keeps waiting right up to the expiry', function () {
    config(['billkit.pending_checkout_ttl' => 600]);

    waitOnCheckout($this->user, now()->subMinutes(9)->toDateTimeString());

    expect(portalPayload($this->actingAs($this->user)->get('/billing'))['state'])
        ->toBe('pending');
});

it('treats a wait recorded before the column existed as over', function () {
    $this->user->customer->forceFill([
        'pending_checkout_id' => 'chk_legacy',
        'pending_checkout_at' => null,
    ])->save();

    expect(portalPayload($this->actingAs($this->user)->get('/billing'))['state'])
        ->toBe('none');
});

it('waits indefinitely when the expiry is switched off', function () {
    config(['billkit.pending_checkout_ttl' => 0]);

    waitOnCheckout($this->user, now()->subYear()->toDateTimeString());

    expect(portalPayload($this->actingAs($this->user)->get('/billing'))['state'])
        ->toBe('pending');
});

it('stops the status endpoint reporting a stale wait', function () {
    config(['billkit.pending_checkout_ttl' => 600]);

    waitOnCheckout($this->user, now()->subHour()->toDateTimeString());

    $this->actingAs($this->user)->getJson('/'.BillKit::path().'/status')
        ->assertOk()
        ->assertJsonPath('pending', false);
});

it('records when the wait began', function () {
    $this->actingAs($this->user)
        ->postJson('/'.BillKit::path().'/pending-checkout', ['checkout_id' => 'chk_new'])
        ->assertOk();

    $customer = $this->user->customer->fresh();

    expect($customer->pending_checkout_id)->toBe('chk_new')
        ->and($customer->pending_checkout_at)->not->toBeNull();
});

it('clears the timestamp along with the checkout', function () {
    waitOnCheckout($this->user);

    app(\BillKit\Contracts\Services\CheckoutService::class)->clearPending($this->user);

    $customer = $this->user->customer->fresh();

    expect($customer->pending_checkout_id)->toBeNull()
        ->and($customer->pending_checkout_at)->toBeNull();
});

it('shows the subscription rather than the wait once one exists', function () {
    waitOnCheckout($this->user);

    $this->createSubscription($this->user);

    expect(portalPayload($this->actingAs($this->user)->get('/billing'))['state'])
        ->toBe('active');
});

it('ignores a checkout reported after the webhook already landed', function () {
    // Paddle's webhook can beat the browser to the punch.
    $this->createSubscription($this->user);

    $this->actingAs($this->user)
        ->postJson('/'.BillKit::path().'/pending-checkout', ['checkout_id' => 'chk_late'])
        ->assertOk();

    expect($this->user->customer->fresh()->pending_checkout_id)->toBeNull();
});

it('stops waiting once the subscription exists, even with a checkout on file', function () {
    waitOnCheckout($this->user);

    $this->createSubscription($this->user);

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalPayload($response)['pendingCheckoutId'])->toBeNull()
        ->and(portalPayload($response)['state'])->toBe('active');
});

it('reports the wait as over to a polling portal once subscribed', function () {
    waitOnCheckout($this->user);

    $this->createSubscription($this->user);

    $this->actingAs($this->user)->getJson('/'.BillKit::path().'/status')
        ->assertOk()
        ->assertJsonPath('pending', false)
        ->assertJsonPath('subscribed', true);
});
