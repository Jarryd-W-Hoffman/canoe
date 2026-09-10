<?php

use Laravel\Paddle\Transaction;

beforeEach(function () {
    $this->user = $this->createBillableUser();
});

it('renders the billing portal for the current billable', function () {
    $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('payablePortal', false)
        ->assertSee('Starter')
        ->assertSee('Pro')
        ->assertSee('Subscribe')
        ->assertSee('$19.00', false)
        ->assertSee('$29.00', false);
});

it('redirects unauthenticated guests to the login page', function () {
    $this->get('/billing')
        ->assertRedirect(route('login'));
});

it('forbids users from accessing another billable portal', function () {
    $other = $this->createBillableUser(['email' => 'other@example.com']);

    $this->actingAs($this->user)
        ->get('/billing/user/'.$other->getKey())
        ->assertForbidden();
});

it('exposes the subscribed state and trial information in the portal', function () {
    $this->createSubscription($this->user);

    $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('Current plan')
        ->assertSee('Change plan')
        ->assertSee('"subscribed":true', false);
});

it('offers a way to cancel while the subscription is on a trial', function () {
    $this->createSubscription($this->user, 'pri_starter_monthly', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('Cancel subscription');
});

it('renders the portal when the Paddle subscription reference is invalid', function () {
    $this->createSubscription($this->user, overrides: ['paddle_id' => 'sub_invalid']);

    Http::fake(array_merge([
        'sandbox-api.paddle.com/subscriptions/sub_invalid*' => Http::response([
            'error' => [
                'code' => 'invalid_request',
                'message' => 'Invalid request.',
                'validation_errors' => [
                    ['field' => 'id', 'message' => 'invalid input'],
                ],
            ],
        ], 422),
    ], $this->paddleFakeTable()));

    $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('payablePortal', false);
});

it('assigns a Paddle customer when a billable is created', function () {
    expect($this->user->paddleId())->toBe('ctm_test_1')
        ->and($this->user->customer->trial_ends_at)->toBeNull();
});

it('does not claim a trial or pending state for a fresh billable', function () {
    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('You are not subscribed yet.');

    $payload = portalPayload($response);

    expect($payload['state'])->toBe('none')
        ->and($payload['subscribed'])->toBeFalse()
        ->and($payload['trial']['onTrial'])->toBeFalse()
        ->and($payload['trial']['endsAt'])->toBeNull();
});

it('advertises a free trial on plan cards that have a Paddle trial period', function () {
    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $payload = portalPayload($response);

    $starter = collect($payload['plans']['monthly'])->firstWhere('name', 'Starter');
    $pro = collect($payload['plans']['monthly'])->firstWhere('name', 'Pro');

    expect($starter['trial'])->toBe('7-day free trial')
        ->and($pro['trial'])->toBeNull();

    $response->assertSee('7-day free trial');
});

it('shows the trial banner for a subscription that is trialing', function () {
    $this->createSubscription($this->user, 'pri_starter_monthly', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $payload = portalPayload($response);

    expect($payload['state'])->toBe('trialing')
        ->and($payload['trial']['onTrial'])->toBeTrue()
        ->and($payload['trial']['endsAt'])->not->toBeNull();

    $response->assertSee('Your free trial ends on');
});

it('shows the saved card as the payment method on the portal', function () {
    $this->createSubscription($this->user);

    $this->paymentMethods = [
        [
            'id' => 'paymtd_1',
            'customer_id' => 'ctm_test_1',
            'address_id' => 'add_1',
            'type' => 'card',
            'card' => [
                'type' => 'visa',
                'last4' => '1111',
                'expiry_month' => 10,
                'expiry_year' => 2024,
                'cardholder_name' => 'Jarryd Portela',
            ],
            'origin' => 'subscription',
            'saved_at' => now()->toRfc3339String(),
            'updated_at' => now()->toRfc3339String(),
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $paymentMethod = portalPayload($response)['paymentMethod'];

    expect($paymentMethod)->toBe([
        'hasPaymentMethod' => true,
        'type' => 'card',
        'description' => 'a Visa credit card ending in 1111 that expires on 10/2024',
        'last4' => '1111',
        'expiry' => '10/2024',
        'email' => null,
    ]);

    $response->assertSee('Update payment method');
});

it('shows a paypal payment method on the portal', function () {
    $this->createSubscription($this->user);

    $this->paymentMethods = [
        [
            'id' => 'paymtd_2',
            'customer_id' => 'ctm_test_1',
            'address_id' => 'add_1',
            'type' => 'paypal',
            'paypal' => [
                'email' => 'jarryd@example.com',
                'reference' => null,
            ],
            'origin' => 'subscription',
            'saved_at' => now()->toRfc3339String(),
            'updated_at' => now()->toRfc3339String(),
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $paymentMethod = portalPayload($response)['paymentMethod'];

    expect($paymentMethod['hasPaymentMethod'])->toBeTrue()
        ->and($paymentMethod['description'])->toBe('PayPal (jarryd@example.com)')
        ->and($paymentMethod['email'])->toBe('jarryd@example.com');
});

it('shows the paypal payment method from the latest payment method change transaction', function () {
    $this->createSubscription($this->user);

    $this->paymentMethodTransactions = [
        [
            'id' => 'txn_change_1',
            'created_at' => now()->toIso8601String(),
            'origin' => 'subscription_payment_method_change',
            'payments' => [
                [
                    'method_details' => [
                        'type' => 'paypal',
                        'card' => null,
                        'paypal' => [
                            'email' => 'jarryd@example.com',
                            'reference' => 'B-1',
                        ],
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $paymentMethod = portalPayload($response)['paymentMethod'];

    expect($paymentMethod)->toBe([
        'hasPaymentMethod' => true,
        'type' => 'paypal',
        'description' => 'PayPal (jarryd@example.com)',
        'last4' => null,
        'expiry' => null,
        'email' => 'jarryd@example.com',
    ]);
});

it('shows the card from the latest payment method change transaction', function () {
    $this->createSubscription($this->user);

    $this->paymentMethodTransactions = [
        [
            'id' => 'txn_change_1',
            'created_at' => now()->toIso8601String(),
            'origin' => 'subscription_payment_method_change',
            'payments' => [
                [
                    'method_details' => [
                        'type' => 'card',
                        'card' => [
                            'type' => 'visa',
                            'last4' => '4242',
                            'expiry_month' => 12,
                            'expiry_year' => 2032,
                            'cardholder_name' => 'Jarryd Portela',
                        ],
                        'paypal' => null,
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $paymentMethod = portalPayload($response)['paymentMethod'];

    expect($paymentMethod)->toBe([
        'hasPaymentMethod' => true,
        'type' => 'card',
        'description' => 'a Visa credit card ending in 4242 that expires on 12/2032',
        'last4' => '4242',
        'expiry' => '12/2032',
        'email' => null,
    ]);
});

it('uses the most recent payment method change transaction', function () {
    $this->createSubscription($this->user);

    $this->paymentMethodTransactions = [
        [
            'id' => 'txn_change_older',
            'created_at' => now()->subDays(2)->toIso8601String(),
            'origin' => 'subscription_payment_method_change',
            'payments' => [
                ['method_details' => ['type' => 'card', 'card' => ['type' => 'visa', 'last4' => '1111', 'expiry_month' => 1, 'expiry_year' => 2029], 'paypal' => null]],
            ],
        ],
        [
            'id' => 'txn_change_latest',
            'created_at' => now()->toIso8601String(),
            'origin' => 'subscription_payment_method_change',
            'payments' => [
                ['method_details' => ['type' => 'paypal', 'card' => null, 'paypal' => ['email' => 'new@example.com', 'reference' => 'B-2']]],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $paymentMethod = portalPayload($response)['paymentMethod'];

    expect($paymentMethod['description'])->toBe('PayPal (new@example.com)')
        ->and($paymentMethod['email'])->toBe('new@example.com');
});

it('keeps the payment method after a plan change shadows the change transaction', function () {
    $this->createSubscription($this->user);

    $this->paymentMethodTransactions = [
        [
            'id' => 'txn_plan_update',
            'created_at' => now()->toIso8601String(),
            'origin' => 'subscription_update',
            'payments' => [],
        ],
        [
            'id' => 'txn_change_1',
            'created_at' => now()->subMinutes(5)->toIso8601String(),
            'origin' => 'subscription_payment_method_change',
            'payments' => [
                [
                    'method_details' => [
                        'type' => 'paypal',
                        'card' => null,
                        'paypal' => [
                            'email' => 'jarryd@example.com',
                            'reference' => 'B-1',
                        ],
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $paymentMethod = portalPayload($response)['paymentMethod'];

    expect($paymentMethod['hasPaymentMethod'])->toBeTrue()
        ->and($paymentMethod['description'])->toBe('PayPal (jarryd@example.com)')
        ->and($paymentMethod['email'])->toBe('jarryd@example.com');
});

it('prompts to add a payment method when none is saved', function () {
    $this->createSubscription($this->user);

    $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('You do not have a payment method on file yet.')
        ->assertSee('Add payment method');
});

it('shows the past-due banner, payment method, and recovery labels for a past-due subscription', function () {
    $this->createSubscription($this->user, 'pri_starter_monthly', [
        'status' => 'past_due',
    ]);

    $this->paymentMethodTransactions = [
        [
            'id' => 'txn_change_1',
            'created_at' => now()->toIso8601String(),
            'origin' => 'subscription_payment_method_change',
            'payments' => [
                [
                    'method_details' => [
                        'type' => 'paypal',
                        'card' => null,
                        'paypal' => ['email' => 'jarryd@example.com', 'reference' => 'B-1'],
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $payload = portalPayload($response);

    expect($payload['state'])->toBe('past_due')
        ->and($payload['subscribed'])->toBeFalse()
        ->and($payload['paymentMethod']['description'])->toBe('PayPal (jarryd@example.com)');

    $response->assertSee('Your most recent payment failed.')
        ->assertSee('Update payment method')
        ->assertSee("state === 'past_due' ? updatePaymentMethod() : select(plan.name)", false);
});

it('shows the terms and privacy policy links in the footer', function () {
    config(['payable.terms_url' => 'https://example.com/terms', 'payable.privacy_url' => 'https://example.com/privacy']);

    $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk()
        ->assertSee('https://example.com/terms')
        ->assertSee('Terms of Service')
        ->assertSee('https://example.com/privacy')
        ->assertSee('Privacy Policy');
});

it('shows the upcoming invoice as the first row of the invoices table', function () {
    $this->createSubscription($this->user);

    $this->nextTransaction = [
        'billing_period' => [
            'starts_at' => '2026-10-08T10:43:17.083Z',
            'ends_at' => '2026-11-08T10:43:17.083Z',
        ],
        'details' => [
            'totals' => [
                'currency_code' => 'USD',
                'grand_total' => 999,
            ],
        ],
    ];

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $response->assertSee('Upcoming')
        ->assertSee('Billing period 2026-10-08 — 2026-11-08')
        ->assertSee('$9.99', false)
        ->assertSee('Scheduled')
        ->assertDontSee('You do not have any invoices yet.')
        ->assertDontSee('Amount due');
});

it('keeps the upcoming invoice on the first page only', function () {
    for ($i = 1; $i <= 7; $i++) {
        Transaction::create([
            'billable_type' => \Payable\Tests\User::class,
            'billable_id' => $this->user->getKey(),
            'paddle_id' => "txn_up_{$i}",
            'status' => Transaction::STATUS_COMPLETED,
            'currency' => 'USD',
            'total' => 1900,
            'tax' => 0,
            'invoice_number' => "INV-{$i}",
            'billed_at' => now()->subMinutes($i),
        ]);
    }

    $this->createSubscription($this->user);

    $this->nextTransaction = [
        'billing_period' => [
            'starts_at' => '2026-10-08T10:43:17.083Z',
            'ends_at' => '2026-11-08T10:43:17.083Z',
        ],
        'details' => [
            'totals' => [
                'currency_code' => 'USD',
                'grand_total' => 999,
            ],
        ],
    ];

    $this->actingAs($this->user)->get('/billing')
        ->assertOk()
        ->assertSee('Upcoming')
        ->assertSee('INV-1')
        ->assertSee('INV-2')
        ->assertSee('INV-3')
        ->assertSee('INV-4')
        ->assertDontSee('INV-5')
        ->assertSeeText('Showing 1 to 5 of 8 results');

    $this->actingAs($this->user)->get('/billing?page=2')
        ->assertOk()
        ->assertSee('INV-5')
        ->assertSee('INV-6')
        ->assertSee('INV-7')
        ->assertDontSee('INV-4')
        ->assertDontSee('Upcoming')
        ->assertDontSee('Scheduled')
        ->assertSeeText('Showing 6 to 8 of 8 results');
});

it('shifts the invoice offset when the upcoming invoice takes the first slot', function () {
    for ($i = 1; $i <= 12; $i++) {
        Transaction::create([
            'billable_type' => \Payable\Tests\User::class,
            'billable_id' => $this->user->getKey(),
            'paddle_id' => "txn_off_{$i}",
            'status' => Transaction::STATUS_COMPLETED,
            'currency' => 'USD',
            'total' => 1900,
            'tax' => 0,
            'invoice_number' => "INV-{$i}",
            'billed_at' => now()->subMinutes($i),
        ]);
    }

    $this->createSubscription($this->user);

    $this->nextTransaction = [
        'billing_period' => [
            'starts_at' => '2026-10-08T10:43:17.083Z',
            'ends_at' => '2026-11-08T10:43:17.083Z',
        ],
        'details' => [
            'totals' => [
                'currency_code' => 'USD',
                'grand_total' => 999,
            ],
        ],
    ];

    $this->actingAs($this->user)->get('/billing?page=2')
        ->assertOk()
        ->assertSee('INV-5')
        ->assertSee('INV-6')
        ->assertSee('INV-7')
        ->assertSee('INV-8')
        ->assertSee('INV-9')
        ->assertDontSee('INV-4')
        ->assertDontSee('INV-10')
        ->assertSeeText('Showing 6 to 10 of 13 results')
        ->assertDontSee('Upcoming');
});