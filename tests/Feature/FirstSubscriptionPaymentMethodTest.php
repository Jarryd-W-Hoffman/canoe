<?php

/**
 * A customer who has only ever subscribed has no saved payment methods at
 * Paddle — that list stays empty until something saves one. The method
 * they paid with lives on the checkout's own transaction, whose origin is
 * "web" rather than a payment method change.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();

    $this->createSubscription($this->user);

    // Paddle reports nothing here for a freshly subscribed customer.
    $this->paymentMethods = [];
});

function paidWith(array $methodDetails, string $origin = 'web', string $createdAt = '2026-09-20T10:00:00Z'): array
{
    return [
        'id' => 'txn_'.md5($createdAt),
        'created_at' => $createdAt,
        'status' => 'completed',
        'origin' => $origin,
        'payments' => [['status' => 'captured', 'method_details' => $methodDetails]],
    ];
}

function portalPaymentMethod($test): array
{
    return portalPayload($test->actingAs($test->user)->get('/billing')->assertOk())['paymentMethod'];
}

it('shows the card taken at the original checkout', function () {
    $this->paymentMethodTransactions = [
        paidWith([
            'type' => 'card',
            'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 3, 'expiry_year' => 2031],
        ]),
    ];

    expect(portalPaymentMethod($this))
        ->toMatchArray([
            'hasPaymentMethod' => true,
            'description' => 'a Visa credit card ending in 4242 that expires on 03/2031',
            'last4' => '4242',
        ]);
});

it('shows the PayPal account taken at the original checkout', function () {
    $this->paymentMethodTransactions = [
        paidWith([
            'type' => 'paypal',
            'card' => null,
            'paypal' => ['email' => 'buyer@example.com', 'reference' => 'B-1'],
        ]),
    ];

    expect(portalPaymentMethod($this))
        ->toMatchArray([
            'hasPaymentMethod' => true,
            'description' => 'PayPal (buyer@example.com)',
            'email' => 'buyer@example.com',
        ]);
});

it('shows the method a trialing subscription will be billed with', function () {
    $this->user->subscription()->forceFill([
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(7),
    ])->save();

    $this->paymentMethodTransactions = [
        paidWith([
            'type' => 'card',
            'card' => ['type' => 'mastercard', 'last4' => '1111', 'expiry_month' => 1, 'expiry_year' => 2030],
        ]),
    ];

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['state'])->toBe('trialing')
        ->and($payload['paymentMethod']['hasPaymentMethod'])->toBeTrue()
        ->and($payload['paymentMethod']['last4'])->toBe('1111');
});

it('prefers a later payment method change over the original checkout', function () {
    $this->paymentMethodTransactions = [
        paidWith(
            ['type' => 'paypal', 'card' => null, 'paypal' => ['email' => 'new@example.com']],
            'subscription_payment_method_change',
            '2026-09-24T10:00:00Z',
        ),
        paidWith([
            'type' => 'card',
            'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 3, 'expiry_year' => 2031],
        ]),
    ];

    expect(portalPaymentMethod($this)['description'])->toBe('PayPal (new@example.com)');
});

it('looks past a completed transaction that took no payment', function () {
    // A method change awaiting authorization completes with no payments.
    $pending = paidWith([], 'subscription_payment_method_change', '2026-09-25T10:00:00Z');
    $pending['payments'] = [];

    $this->paymentMethodTransactions = [
        $pending,
        paidWith([
            'type' => 'card',
            'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 3, 'expiry_year' => 2031],
        ]),
    ];

    expect(portalPaymentMethod($this)['last4'])->toBe('4242');
});

it('falls back to a saved method when no transaction carries one', function () {
    $this->paymentMethodTransactions = [];

    $this->paymentMethods = [[
        'type' => 'card',
        'card' => ['type' => 'discover', 'last4' => '9999', 'expiry_month' => 6, 'expiry_year' => 2029],
    ]];

    expect(portalPaymentMethod($this)['last4'])->toBe('9999');
});

it('reports no method when Paddle knows of none', function () {
    $this->paymentMethodTransactions = [];

    expect(portalPaymentMethod($this)['hasPaymentMethod'])->toBeFalse();
});

it('shows the card that paid, not one declined before it', function () {
    // Paddle lists a transaction's payment attempts newest first: here the
    // customer's first card was declined and they paid with a second.
    $this->paymentMethodTransactions = [[
        'id' => 'txn_retried',
        'created_at' => '2026-09-20T10:00:00Z',
        'status' => 'completed',
        'origin' => 'web',
        'payments' => [
            ['status' => 'captured', 'method_details' => [
                'type' => 'card',
                'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 3, 'expiry_year' => 2031],
            ]],
            ['status' => 'error', 'method_details' => [
                'type' => 'card',
                'card' => ['type' => 'mastercard', 'last4' => '0002', 'expiry_month' => 1, 'expiry_year' => 2027],
            ]],
        ],
    ]];

    expect(portalPaymentMethod($this)['last4'])->toBe('4242');
});
