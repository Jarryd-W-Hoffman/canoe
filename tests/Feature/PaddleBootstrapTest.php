<?php

/**
 * Paddle.js reads its environment from Paddle.Environment.set(), which has
 * to run before Paddle.Initialize(). Passing an environment to Initialize
 * does nothing, so a sandbox token would be sent to production and Paddle
 * answers the checkout with a 403 — a failure that only appears when a
 * customer opens the overlay, which is why it is pinned here.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();
});

it('puts Paddle into sandbox before initializing it', function () {
    config(['cashier.sandbox' => true]);

    $html = $this->actingAs($this->user)->get('/billing')->assertOk()->getContent();

    expect($html)->toContain("Paddle.Environment.set('sandbox')");

    expect(strpos($html, "Paddle.Environment.set('sandbox')"))
        ->toBeLessThan(strpos($html, 'Paddle.Initialize('));
});

it('leaves Paddle on production when the application is not in sandbox', function () {
    config(['cashier.sandbox' => false]);

    $html = $this->actingAs($this->user)->get('/billing')->assertOk()->getContent();

    expect($html)->not->toContain('Paddle.Environment.set');
});

it('initializes Paddle with the client side token', function () {
    config(['cashier.client_side_token' => 'test_token_abc']);

    $html = $this->actingAs($this->user)->get('/billing')->assertOk()->getContent();

    expect($html)->toContain('Paddle.Initialize(')
        ->toContain('"test_token_abc"');
});

it('forwards Paddle events to the portal', function () {
    $html = $this->actingAs($this->user)->get('/billing')->assertOk()->getContent();

    // The checkout lifecycle reaches React through this event.
    expect($html)->toContain('eventCallback')
        ->toContain("new CustomEvent('paddle-event'");
});

it('forwards the whole Paddle event object', function () {
    $html = $this->actingAs($this->user)->get('/billing')->assertOk()->getContent();

    // Paddle calls eventCallback with one { name, data } argument. Declaring
    // two parameters leaves the second undefined, and the portal then never
    // hears that a checkout finished.
    expect($html)->toContain('eventCallback: function (event)')
        ->not->toContain('eventCallback: function (event, data)');

    expect($html)->toContain('detail: event');
});

it('loads Paddle.js before the portal bundle', function () {
    $html = $this->actingAs($this->user)->get('/billing')->assertOk()->getContent();

    expect(strpos($html, 'cdn.paddle.com/paddle/v2/paddle.js'))
        ->toBeLessThan(strpos($html, 'vendor/payable/payable.js'));
});
