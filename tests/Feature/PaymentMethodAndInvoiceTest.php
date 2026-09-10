<?php

use Laravel\Paddle\Subscription;
use Laravel\Paddle\Transaction;

it('creates a payment method update transaction for an active subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/payable/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('creates a payment method update transaction for a trialing subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $this->actingAs($user)->putJson('/payable/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('creates a payment method update transaction for a past-due subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', [
        'status' => 'past_due',
    ]);

    $this->actingAs($user)->putJson('/payable/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('rejects payment method updates without an active subscription', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->putJson('/payable/subscription/payment-method')
        ->assertStatus(422);
});

it('records the pending checkout id for the billable', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/payable/pending-checkout', [
        'checkout_id' => 'chk_123',
    ])->assertOk();

    expect($user->customer->fresh()->pending_checkout_id)->toBe('chk_123');
});

it('reports pending and subscribed status', function () {
    $user = $this->createBillableUser();

    $user->customer->forceFill(['pending_checkout_id' => 'chk_123'])->save();

    $this->actingAs($user)->getJson('/payable/status')
        ->assertOk()
        ->assertJsonPath('pending', true)
        ->assertJsonPath('subscribed', false);
});

it('lists completed transactions as invoices on the portal', function () {
    $user = $this->createBillableUser();

    Transaction::create([
        'billable_type' => \Payable\Tests\User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_1',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'invoice_number' => 'INV-1',
        'billed_at' => now(),
    ]);

    $this->actingAs($user)->get('/billing')
        ->assertOk()
        ->assertSee('INV-1');
});

it('does not list completed transactions without an issued invoice', function () {
    $user = $this->createBillableUser();

    Transaction::create([
        'billable_type' => \Payable\Tests\User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_without_invoice',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'billed_at' => now(),
    ]);

    Transaction::create([
        'billable_type' => \Payable\Tests\User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_with_invoice',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 1900,
        'tax' => 0,
        'invoice_number' => 'INV-2',
        'billed_at' => now(),
    ]);

    $this->actingAs($user)->get('/billing')
        ->assertOk()
        ->assertSee('INV-2')
        ->assertDontSee('txn_without_invoice');
});

it('paginates invoices five per page with adjacent page links', function () {
    $user = $this->createBillableUser();

    for ($i = 1; $i <= 12; $i++) {
        Transaction::create([
            'billable_type' => \Payable\Tests\User::class,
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

    $this->actingAs($user)->get('/billing')
        ->assertOk()
        ->assertSee('INV-1')
        ->assertSee('INV-2')
        ->assertSee('INV-3')
        ->assertSee('INV-4')
        ->assertSee('INV-5')
        ->assertDontSee('INV-6')
        ->assertSeeText('Showing 1 to 5 of 12 results')
        ->assertSee('aria-current', false)
        ->assertSee('?page=2');

    $this->actingAs($user)->get('/billing?page=2')
        ->assertOk()
        ->assertSee('INV-6')
        ->assertSee('INV-7')
        ->assertSee('INV-8')
        ->assertSee('INV-9')
        ->assertSee('INV-10')
        ->assertDontSee('INV-11')
        ->assertSeeText('Showing 6 to 10 of 12 results')
        ->assertSee('?page=1')
        ->assertSee('?page=3')
        ->assertDontSee('?page=4');

    $this->actingAs($user)->get('/billing?page=3')
        ->assertOk()
        ->assertSee('INV-11')
        ->assertSee('INV-12')
        ->assertDontSee('INV-10')
        ->assertSeeText('Showing 11 to 12 of 12 results')
        ->assertSee('?page=2')
        ->assertDontSee('?page=4');
});

it('shows ellipses around the pagination window on larger datasets', function () {
    $user = $this->createBillableUser();

    for ($i = 1; $i <= 30; $i++) {
        Transaction::create([
            'billable_type' => \Payable\Tests\User::class,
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

    $html = $this->actingAs($user)->get('/billing?page=3')->getContent();

    preg_match('/aria-label="Pagination".*?<\/nav>/s', $html, $m);
    $nav = $m[0];

    expect($nav)->toContain('?page=1')
        ->toContain('?page=2')
        ->toContain('?page=4')
        ->toContain('?page=6')
        ->toContain('&hellip;')
        ->not->toContain('?page=5')
        ->not->toContain('?page=7');

    $this->actingAs($user)->get('/billing?page=3')
        ->assertOk()
        ->assertSeeText('Showing 11 to 15 of 30 results');
});

it('redirects back to the portal when an invoice PDF is not available yet', function () {
    $user = $this->createBillableUser();

    $transaction = Transaction::create([
        'billable_type' => \Payable\Tests\User::class,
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