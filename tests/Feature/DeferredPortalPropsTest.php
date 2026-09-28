<?php

use Illuminate\Support\Facades\Http;

/**
 * The portal renders from what BillKit holds locally plus one pricing call,
 * and defers everything else it needs from Paddle, so the page no longer
 * waits on a string of API round trips before it can paint.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();

    $this->createSubscription($this->user, 'pri_pro_monthly');
});

/**
 * The Paddle API paths requested so far.
 *
 * @return array<int, string>
 */
function paddleCalls(): array
{
    return Http::recorded()
        ->map(fn (array $pair) => parse_url($pair[0]->url(), PHP_URL_PATH))
        ->values()
        ->all();
}

it('defers what it needs from Paddle beyond pricing', function () {
    $page = $this->actingAs($this->user)->get('/billing')->assertOk()->viewData('page');

    expect($page['deferredProps'])->toEqual([
        'payments' => ['lastPayment', 'nextPayment'],
        'payment-method' => ['paymentMethod'],
        'invoices' => ['invoices', 'upcomingInvoice'],
        'account-credit' => ['accountCredit'],
    ])->and($page['props'])->not->toHaveKeys([
        'lastPayment', 'nextPayment', 'paymentMethod', 'invoices', 'upcomingInvoice', 'accountCredit',
    ]);
});

it('renders the page with a single call to Paddle', function () {
    $this->actingAs($this->user)->get('/billing')->assertOk();

    expect(paddleCalls())->toBe(['/pricing-preview']);
});

it('loads each deferred group without pricing the plans again', function (array $props, array $calls) {
    $page = $this->actingAs($this->user)->get('/billing')->viewData('page');

    Http::fake($this->paddleFakeTable());

    $loaded = deferredPortalProps($page, $props);

    expect(array_keys($loaded))->toEqualCanonicalizing($props)
        ->and(paddleCalls())->toEqualCanonicalizing($calls);
})->with([
    'payments' => [['lastPayment', 'nextPayment'], ['/subscriptions/sub_test']],
    'payment method' => [['paymentMethod'], ['/transactions', '/customers/ctm_test_1/payment-methods']],
    // The upcoming invoice feeds both props, and is fetched once for them.
    'invoices' => [['invoices', 'upcomingInvoice'], ['/subscriptions/sub_test']],
    'account credit' => [['accountCredit'], ['/customers/ctm_test_1/credit-balances']],
]);

it('pages through invoices without pricing the plans again', function () {
    $page = $this->actingAs($this->user)->get('/billing')->viewData('page');

    Http::fake($this->paddleFakeTable());

    deferredPortalProps(array_merge($page, ['url' => '/billing?page=2']), ['invoices']);

    expect(paddleCalls())->not->toContain('/pricing-preview');
});
