<?php

use Illuminate\Support\Facades\Http;

/**
 * A customer's account credit — from a prorated downgrade, say — is spent
 * on their renewals before their card is charged. The portal shows what
 * they have, so a covered renewal is never a surprise.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();
});

function creditBalance(int $available, string $currency = 'USD'): array
{
    return [
        'customer_id' => 'ctm_test_1',
        'currency_code' => $currency,
        'balance' => ['available' => (string) $available, 'reserved' => '0', 'used' => '0'],
    ];
}

function accountCredit($test)
{
    return portalPayload($test->actingAs($test->user)->get('/billing')->assertOk())['accountCredit'];
}

it('shows the account credit the customer has', function () {
    $this->createSubscription($this->user);

    $this->creditBalances = [creditBalance(568995)];

    expect(accountCredit($this))->toBe([['amount' => '$5,689.95', 'currency' => 'USD']]);
});

it('shows each currency the customer holds credit in', function () {
    $this->createSubscription($this->user);

    $this->creditBalances = [creditBalance(1000), creditBalance(2500, 'EUR')];

    expect(collect(accountCredit($this))->pluck('currency')->all())->toBe(['USD', 'EUR']);
});

it('shows nothing when there is no credit to spend', function () {
    $this->createSubscription($this->user);

    // Paddle keeps a balance once there has been credit, even when it is spent.
    $this->creditBalances = [creditBalance(0)];

    expect(accountCredit($this))->toBeNull();
});

it('does not ask Paddle about a billable that is not a customer yet', function () {
    expect(accountCredit($this))->toBeNull();

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'credit-balances'));
});

it('leaves credit out rather than failing when Paddle does', function () {
    $this->createSubscription($this->user);

    $this->fakePaddleWith([
        'sandbox-api.paddle.com/customers/*/credit-balances' => Http::response([], 500),
    ]);

    expect(accountCredit($this))->toBeNull();
});
