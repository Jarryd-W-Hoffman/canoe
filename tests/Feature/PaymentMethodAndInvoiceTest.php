<?php

use Laravel\Paddle\Transaction;
use Payable\Payable;
use Payable\Tests\User;

it('creates a payment method update transaction for an active subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('creates a payment method update transaction for a trialing subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('creates a payment method update transaction for a past-due subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', [
        'status' => 'past_due',
    ]);

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('rejects payment method updates without an active subscription', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->putJson('/'.Payable::path().'/subscription/payment-method')
        ->assertStatus(422);
});

it('records the pending checkout id for the billable', function () {
    $user = $this->createBillableUser();

    $this->createCustomer($user);

    $this->actingAs($user)->postJson('/'.Payable::path().'/pending-checkout', [
        'checkout_id' => 'chk_123',
    ])->assertOk();

    expect($user->customer->fresh()->pending_checkout_id)->toBe('chk_123');
});

it('reports pending and subscribed status', function () {
    $user = $this->createBillableUser();

    $this->createCustomer($user)->forceFill([
        'pending_checkout_id' => 'chk_123',
        'pending_checkout_at' => now(),
    ])->save();

    $this->actingAs($user)->getJson('/'.Payable::path().'/status')
        ->assertOk()
        ->assertJsonPath('pending', true)
        ->assertJsonPath('subscribed', false);
});

it('lists completed transactions as invoices on the portal', function () {
    $user = $this->createBillableUser();

    Transaction::create([
        'billable_type' => User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_1',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'invoice_number' => 'INV-1',
        'billed_at' => now(),
    ]);

    $invoices = portalPayload($this->actingAs($user)->get('/billing')->assertOk())['invoices'];

    expect(invoiceNumbers($invoices))->toBe(['INV-1']);
});

it('does not list completed transactions without an issued invoice', function () {
    $user = $this->createBillableUser();

    Transaction::create([
        'billable_type' => User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_without_invoice',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'billed_at' => now(),
    ]);

    Transaction::create([
        'billable_type' => User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_with_invoice',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'invoice_number' => 'INV-2',
        'billed_at' => now(),
    ]);

    $invoices = portalPayload($this->actingAs($user)->get('/billing')->assertOk())['invoices'];

    expect(invoiceNumbers($invoices))->toBe(['INV-2']);
});

it('paginates invoices five per page with adjacent page links', function () {
    $user = $this->createBillableUser();

    for ($i = 1; $i <= 12; $i++) {
        Transaction::create([
            'billable_type' => User::class,
            'billable_id' => $user->getKey(),
            'paddle_id' => "txn_inv_{$i}",
            'status' => Transaction::STATUS_COMPLETED,
            'currency' => 'USD',
            'total' => 1900,
            'tax' => 0,
            'invoice_number' => "INV-{$i}",
            'billed_at' => now()->subMinutes($i),
        ]);
    }

    $page = fn (string $url) => portalPayload($this->actingAs($user)->get($url)->assertOk())['invoices'];

    $first = $page('/billing');

    expect(invoiceNumbers($first))->toBe(['INV-1', 'INV-2', 'INV-3', 'INV-4', 'INV-5'])
        ->and([$first['current_page'], $first['from'], $first['to'], $first['total'], $first['last_page']])
        ->toBe([1, 1, 5, 12, 3]);

    $second = $page('/billing?page=2');

    expect(invoiceNumbers($second))->toBe(['INV-6', 'INV-7', 'INV-8', 'INV-9', 'INV-10'])
        ->and([$second['current_page'], $second['from'], $second['to']])->toBe([2, 6, 10]);

    $third = $page('/billing?page=3');

    expect(invoiceNumbers($third))->toBe(['INV-11', 'INV-12'])
        ->and([$third['current_page'], $third['from'], $third['to']])->toBe([3, 11, 12]);
});

it('reports the page window metadata the paginator is drawn from', function () {
    $user = $this->createBillableUser();

    for ($i = 1; $i <= 30; $i++) {
        Transaction::create([
            'billable_type' => User::class,
            'billable_id' => $user->getKey(),
            'paddle_id' => "txn_ellipsis_{$i}",
            'status' => Transaction::STATUS_COMPLETED,
            'currency' => 'USD',
            'total' => 1900,
            'tax' => 0,
            'invoice_number' => "INV-{$i}",
            'billed_at' => now()->subMinutes($i),
        ]);
    }

    $invoices = portalPayload($this->actingAs($user)->get('/billing?page=3')->assertOk())['invoices'];

    // Which page links and ellipses this produces is the paginator
    // component's job, covered in tests/js/Pagination.test.jsx.
    expect($invoices['current_page'])->toBe(3)
        ->and($invoices['last_page'])->toBe(6)
        ->and($invoices['total'])->toBe(30)
        ->and($invoices['path'])->toContain('/billing');
});

it('redirects back to the portal when an invoice PDF is not available yet', function () {
    $user = $this->createBillableUser();

    $transaction = Transaction::create([
        'billable_type' => User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_no_pdf',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'billed_at' => now(),
    ]);

    $this->actingAs($user)->get(
        route('payable.invoices.download', [
            'type' => 'user',
            'id' => $user->getKey(),
            'transaction' => $transaction->getKey(),
        ])
    )
        ->assertRedirect(route('payable.portal', ['type' => 'user', 'id' => $user->getKey()]))
        ->assertSessionHas('payable_error', 'Your invoice is not available for download yet. Please try again shortly.');
});

it('still reports a Paddle failure it turns into a message on the portal', function () {
    $user = $this->createBillableUser();

    $transaction = Transaction::create([
        'billable_type' => User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_paddle_down',
        'invoice_number' => 'INV-1',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'billed_at' => now(),
    ]);

    Illuminate\Support\Facades\Http::swap(new Illuminate\Http\Client\Factory(app('events')));

    Illuminate\Support\Facades\Http::fake(array_merge($this->paddleFakeTable(), [
        'sandbox-api.paddle.com/transactions*' => Illuminate\Support\Facades\Http::response(
            ['error' => ['type' => 'api_error', 'code' => 'internal_error', 'detail' => 'Paddle fell over.']], 500,
        ),
    ]));

    Illuminate\Support\Facades\Log::spy();

    $this->actingAs($user)->get(
        route('payable.invoices.download', [
            'type' => 'user',
            'id' => $user->getKey(),
            'transaction' => $transaction->getKey(),
        ])
    )->assertSessionHas('payable_error', 'Your invoice is not available for download yet. Please try again shortly.');

    Illuminate\Support\Facades\Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(fn ($message) => str_contains($message, 'Paddle fell over.'));
});
