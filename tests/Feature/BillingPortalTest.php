<?php

use BillKit\Tests\User;
use Illuminate\Support\Facades\Http;
use Laravel\Paddle\Transaction;

beforeEach(function () {
    $this->user = $this->createBillableUser();
});

it('renders the billing portal for the current billable', function () {
    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalComponent($response))->toBe('Portal');

    $payload = portalPayload($response);

    expect(collect($payload['plans']['monthly'])->pluck('name')->all())->toBe(['Starter', 'Pro'])
        ->and(collect($payload['plans']['monthly'])->pluck('price')->all())->toBe(['$19.00', '$29.00'])
        ->and($payload['subscribed'])->toBeFalse();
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

    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

    $payload = portalPayload($response);

    expect($payload['subscribed'])->toBeTrue()
        ->and($payload['currentPlan']['name'])->toBe('Starter')
        ->and($payload['currentInterval'])->toBe('monthly');
});

it('offers a way to cancel while the subscription is on a trial', function () {
    $this->createSubscription($this->user, 'pri_starter_monthly', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalPayload($response)['state'])->toBe('trialing');
});

it('renders the portal when the Paddle subscription reference is invalid', function () {
    $this->createSubscription($this->user, overrides: ['paddle_id' => 'sub_invalid']);

    $this->fakePaddleWith([
        'sandbox-api.paddle.com/subscriptions/sub_invalid*' => Http::response([
            'error' => [
                'code' => 'invalid_request',
                'message' => 'Invalid request.',
                'validation_errors' => [
                    ['field' => 'id', 'message' => 'invalid input'],
                ],
            ],
        ], 422),
    ]);

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    // Load the deferred props too, since they ask about the subscription.
    portalPayload($response);

    expect(portalComponent($response))->toBe('Portal');

    // Paddle really did refuse: the portal rendered in spite of it.
    Http::assertSent(fn ($request, $answer) => str_contains($request->url(), 'sub_invalid') && $answer->status() === 422);
});

it('leaves Paddle alone when a billable is created', function () {
    // Signing up must not depend on Paddle being reachable. The customer is
    // created when there is something to bill them for.
    Http::assertNothingSent();

    expect($this->user->paddleId())->toBeNull();
});

it('still creates a billable when Paddle is down', function () {
    $this->fakePaddleWith(['*' => Http::response(null, 503)]);

    $user = $this->createBillableUser(['email' => 'down@example.com']);

    expect($user->exists)->toBeTrue()
        ->and($user->paddleId())->toBeNull();
});

it('creates the Paddle customer when the billable first checks out', function () {
    $this->actingAs($this->user)->postJson('/billing/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertOk();

    expect($this->user->fresh()->paddleId())->toBe('ctm_test_1');
});

it('does not claim a trial or pending state for a fresh billable', function () {
    $response = $this->actingAs($this->user)
        ->get('/billing')
        ->assertOk();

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

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalPayload($response)['paymentMethod'])->toBe([
        'hasPaymentMethod' => false,
        'type' => null,
        'description' => null,
        'last4' => null,
        'expiry' => null,
        'email' => null,
    ]);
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

});

it('shows the terms and privacy policy links in the footer', function () {
    config(['billkit.terms_url' => 'https://example.com/terms', 'billkit.privacy_url' => 'https://example.com/privacy']);

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    $payload = portalPayload($response);

    expect($payload['termsUrl'])->toBe('https://example.com/terms')
        ->and($payload['privacyUrl'])->toBe('https://example.com/privacy');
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

    $payload = portalPayload($response);

    $first = $payload['invoices']['data'][0];

    expect($first['upcoming'])->toBeTrue()
        ->and($first['due'])->toBe('$9.99')
        ->and($first['startsAt'])->toBe('2026-10-08T10:43:17.083Z')
        ->and($first['endsAt'])->toBe('2026-11-08T10:43:17.083Z')
        ->and($payload['upcomingInvoice']['due'])->toBe('$9.99');
});

it('keeps the upcoming invoice on the first page only', function () {
    for ($i = 1; $i <= 7; $i++) {
        Transaction::create([
            'billable_type' => User::class,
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

    $first = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk())['invoices'];

    expect($first['data'][0]['upcoming'])->toBeTrue()
        ->and(invoiceNumbers($first))->toBe(['INV-1', 'INV-2', 'INV-3', 'INV-4'])
        ->and([$first['from'], $first['to'], $first['total']])->toBe([1, 5, 8]);

    $second = portalPayload($this->actingAs($this->user)->get('/billing?page=2')->assertOk())['invoices'];

    expect(collect($second['data'])->pluck('upcoming')->filter()->all())->toBe([])
        ->and(invoiceNumbers($second))->toBe(['INV-5', 'INV-6', 'INV-7'])
        ->and([$second['from'], $second['to'], $second['total']])->toBe([6, 8, 8]);
});

it('shifts the invoice offset when the upcoming invoice takes the first slot', function () {
    for ($i = 1; $i <= 12; $i++) {
        Transaction::create([
            'billable_type' => User::class,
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

    $invoices = portalPayload($this->actingAs($this->user)->get('/billing?page=2')->assertOk())['invoices'];

    expect(invoiceNumbers($invoices))->toBe(['INV-5', 'INV-6', 'INV-7', 'INV-8', 'INV-9'])
        ->and([$invoices['from'], $invoices['to'], $invoices['total']])->toBe([6, 10, 13])
        ->and(collect($invoices['data'])->pluck('upcoming')->filter()->all())->toBe([]);
});

it('tells the portal how a plan change is billed, so it can say so', function () {
    config()->set('billkit.prorates', 'do_not_bill');

    $response = $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(portalPayload($response)['proration'])->toBe('do_not_bill');
});

it('tells the portal what its header should show', function (?string $logo, ?string $display, string $shown) {
    config(['billkit.brand.logo' => $logo, 'billkit.brand.display' => $display]);

    $brand = $this->actingAs($this->user)->get('/billing')->viewData('page')['props']['brand'];

    expect($brand['display'])->toBe($shown);
})->with([
    'the logo and the name by default' => ['/logo.svg', null, 'both'],
    'the logo alone' => ['/logo.svg', 'logo', 'logo'],
    'the name alone' => ['/logo.svg', 'name', 'name'],
    'the name when there is no logo to show' => [null, 'logo', 'name'],
    'both for a setting it does not know' => ['/logo.svg', 'banner', 'both'],
]);

it('tells the portal which logo to show in dark mode', function (?string $logo, ?string $dark, ?string $shown) {
    config(['billkit.brand.logo' => $logo, 'billkit.brand.logo_dark' => $dark]);

    $brand = $this->actingAs($this->user)->get('/billing')->viewData('page')['props']['brand'];

    expect($brand['logoDark'])->toBe($shown);
})->with([
    'the dark logo alongside the logo' => ['/logo.svg', '/logo-dark.svg', '/logo-dark.svg'],
    'nothing when there is no dark logo' => ['/logo.svg', null, null],
    'nothing without a logo for it to stand in for' => [null, '/logo-dark.svg', null],
]);

it('shows how account credit pays the next renewal', function () {
    $this->createSubscription($this->user);

    // A customer who downgraded mid-period has credit at Paddle, which pays
    // their renewals first: here all of a $69.00 one.
    $this->nextTransaction = [
        'billing_period' => ['starts_at' => '2026-10-28T06:30:02.562Z', 'ends_at' => '2026-11-28T06:30:02.562Z'],
        'details' => ['totals' => ['currency_code' => 'USD', 'total' => 6900, 'credit' => 6900, 'grand_total' => 0]],
    ];

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['nextPayment'])->toMatchArray([
        'amount' => '$0.00',
        'total' => '$69.00',
        'credit' => '$69.00',
        'coveredByCredit' => true,
        'date' => '2026-10-28T06:30:02.562Z',
    ])->and($payload['upcomingInvoice']['credit'])->toBe('$69.00')
        ->and($payload['invoices']['data'][0]['credit'])->toBe('$69.00');
});

it('shows no credit on a renewal the customer pays in full', function () {
    $this->createSubscription($this->user);

    $this->nextTransaction = [
        'billing_period' => ['starts_at' => '2026-10-28T06:30:02.562Z', 'ends_at' => '2026-11-28T06:30:02.562Z'],
        'details' => ['totals' => ['currency_code' => 'USD', 'total' => 6900, 'credit' => 0, 'grand_total' => 6900]],
    ];

    $payload = portalPayload($this->actingAs($this->user)->get('/billing')->assertOk());

    expect($payload['nextPayment']['amount'])->toBe('$69.00')
        ->and($payload['nextPayment']['credit'])->toBeNull()
        ->and($payload['nextPayment']['coveredByCredit'])->toBeFalse();
});
