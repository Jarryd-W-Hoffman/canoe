<?php

use Canoe\Billables\BillableRegistry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Laravel\Paddle\Transaction;

/*
 * The portal states the user manual's screenshots are taken of.
 *
 * Each test renders the real portal for a demo customer, with Paddle
 * faked, and writes the page — its deferred props already filled in — to
 * tests/Manual/__states__. scripts/screenshots.mjs then opens each one in
 * a browser and saves the screenshots into docs/manual/images:
 *
 *     npm run build && npm run screenshots
 *
 * Run that after changing what the portal looks like, and commit the
 * images it writes.
 */

const DEMO_PRICES = [
    'pri_starter_monthly' => 1900,
    'pri_starter_monthly_trial' => 1900,
    'pri_starter_yearly' => 19000,
    'pri_pro_monthly' => 4900,
    'pri_pro_yearly' => 49000,
    'pri_business_monthly' => 9900,
    'pri_business_yearly' => 99000,
];

beforeEach(function () {
    // The same day every time, so the dates in the screenshots only change
    // when the portal does.
    Carbon::setTestNow('2026-11-14 10:00:00');

    config()->set('app.name', 'Acme');
    config()->set('canoe.terms_url', '/terms');
    config()->set('canoe.privacy_url', '/privacy');
    config()->set('canoe.cancellation', 'customer_choice');
    config()->set('canoe.pausing', 'end_of_period');

    config()->set('canoe.billables.user.plans', [
        [
            'name' => 'Starter',
            'short_description' => 'For individuals and side projects.',
            'monthly_id' => 'pri_starter_monthly',
            'monthly_trial_id' => 'pri_starter_monthly_trial',
            'yearly_id' => 'pri_starter_yearly',
            'yearly_incentive' => 'Save 2 months',
            'features' => ['3 projects', 'Email support', '--Custom domains', '--Audit log'],
        ],
        [
            'name' => 'Pro',
            'short_description' => 'For growing teams that ship every week.',
            'monthly_id' => 'pri_pro_monthly',
            'yearly_id' => 'pri_pro_yearly',
            'yearly_incentive' => 'Save 2 months',
            'features' => ['Unlimited projects', 'Priority support', 'Custom domains', '--Audit log'],
        ],
        [
            'name' => 'Business',
            'short_description' => 'For companies with compliance needs.',
            'monthly_id' => 'pri_business_monthly',
            'yearly_id' => 'pri_business_yearly',
            'yearly_incentive' => 'Save 2 months',
            'features' => ['Unlimited projects', 'Priority support', 'Custom domains', 'Audit log'],
        ],
    ]);

    app()->forgetInstance(BillableRegistry::class);

    $this->fakePaddleWith([
        'sandbox-api.paddle.com/pricing-preview' => function ($request) {
            $items = is_array($request['items']) ? $request['items'] : [];

            return Illuminate\Support\Facades\Http::response(['data' => ['details' => [
                'line_items' => array_map(function ($item) {
                    $amount = DEMO_PRICES[$item['price_id']] ?? 0;
                    $formatted = '$'.number_format($amount / 100, 2);

                    return [
                        'price' => [
                            'id' => $item['price_id'],
                            'unit_price' => ['amount' => (string) $amount, 'currency_code' => 'USD'],
                            'billing_cycle' => ['interval' => str_contains($item['price_id'], 'yearly') ? 'year' : 'month', 'frequency' => 1],
                            'trial_period' => $item['price_id'] === 'pri_starter_monthly_trial'
                                ? ['interval' => 'day', 'frequency' => 14, 'requires_payment_method' => true]
                                : null,
                        ],
                        'formatted_totals' => ['total' => $formatted, 'subtotal' => $formatted, 'tax' => '$0.00'],
                        'totals' => ['total' => $amount, 'subtotal' => $amount, 'tax' => 0],
                    ];
                }, $items),
            ]]]);
        },
    ]);

    $this->user = $this->createBillableUser(['name' => 'Sam Rivera', 'email' => 'sam@example.com']);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * A completed transaction, which the portal lists as an invoice.
 */
function demoInvoice($user, string $number, string $billedAt, int $total = 4900): void
{
    Transaction::create([
        'billable_type' => $user::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_'.$number,
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => $total,
        'tax' => 0,
        'invoice_number' => $number,
        'billed_at' => Carbon::parse($billedAt),
    ]);
}

/**
 * The card the demo customer paid with at checkout.
 */
function demoCard(): array
{
    return [[
        'id' => 'txn_card',
        'created_at' => '2026-08-14T10:00:00Z',
        'status' => 'completed',
        'origin' => 'web',
        'payments' => [['status' => 'captured', 'method_details' => [
            'type' => 'card',
            'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 8, 'expiry_year' => 2029],
        ]]],
    ]];
}

/**
 * The renewal Paddle has scheduled for the subscription.
 */
function demoNextTransaction(int $total = 4900, int $credit = 0): array
{
    return [
        'billing_period' => ['starts_at' => '2026-12-14T10:00:00Z', 'ends_at' => '2027-01-14T10:00:00Z'],
        'details' => ['totals' => [
            'currency_code' => 'USD',
            'total' => $total,
            'credit' => $credit,
            'grand_total' => max(0, $total - $credit),
        ]],
    ];
}

/**
 * Give the demo customer a paid-up history: three invoices and a card.
 */
function withHistory($test, int $total = 4900): void
{
    demoInvoice($test->user, 'ACME-1043', '2026-11-14', $total);
    demoInvoice($test->user, 'ACME-0981', '2026-10-14', $total);
    demoInvoice($test->user, 'ACME-0917', '2026-09-14', $total);
    demoInvoice($test->user, 'ACME-0852', '2026-08-14', $total);

    // The Paddle fakes are the test case's own.
    (function () use ($total) {
        $this->paymentMethodTransactions = demoCard();
        $this->nextTransaction = demoNextTransaction($total);
    })->call($test);
}

/**
 * Save the portal the response rendered as tests/Manual/__states__/{name}.html.
 *
 * The deferred props are loaded the way the client loads them and written
 * into the page object, so the page renders complete without a server.
 */
function saveState(TestResponse $response, string $name): void
{
    $page = $response->assertOk()->viewData('page');

    $page['props'] = portalPayload($response);

    unset($page['deferredProps']);

    $json = json_encode($page, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    $html = preg_replace_callback(
        '/(<script data-page="app" type="application\/json">)(.*?)(<\/script>)/s',
        fn (array $match) => $match[1].$json.$match[3],
        $response->getContent(),
        1,
        $count,
    );

    expect($count)->toBe(1, 'The portal rendered no page object to replace.');

    $path = __DIR__."/__states__/{$name}.html";

    File::ensureDirectoryExists(dirname($path));

    file_put_contents($path, $html);
}

it('renders a new customer choosing a plan', function () {
    saveState($this->actingAs($this->user)->get('/billing'), 'new-customer');
});

it('renders a new customer choosing seats', function () {
    $this->billPerSeat();
    config()->set('canoe.billables.user.seat_name', 'member');
    app()->forgetInstance(BillableRegistry::class);

    saveState($this->actingAs($this->user)->get('/billing'), 'new-customer-seats');
});

it('renders a customer waiting on their checkout', function () {
    $this->createCustomer($this->user)->forceFill([
        'pending_checkout_id' => 'chk_demo',
        'pending_checkout_at' => now(),
    ])->save();

    saveState($this->actingAs($this->user)->get('/billing'), 'pending');
});

it('renders a subscribed customer', function () {
    $this->createSubscription($this->user, 'pri_pro_monthly');
    withHistory($this);

    saveState($this->actingAs($this->user)->get('/billing'), 'subscribed');
});

it('renders a customer billed per seat', function () {
    $this->billPerSeat();
    config()->set('canoe.billables.user.seat_name', 'member');
    app()->forgetInstance(BillableRegistry::class);

    $this->createSubscription($this->user, 'pri_pro_monthly', ['quantity' => 5]);
    withHistory($this, 24500);

    saveState($this->actingAs($this->user)->get('/billing'), 'seats');
});

it('renders a customer on a free trial', function () {
    $this->createSubscription($this->user, 'pri_starter_monthly_trial', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(9),
    ]);
    $this->paymentMethodTransactions = demoCard();
    $this->nextTransaction = demoNextTransaction(1900);

    saveState($this->actingAs($this->user)->get('/billing'), 'trialing');
});

it('renders a customer whose payment failed', function () {
    $this->createSubscription($this->user, 'pri_pro_monthly', ['status' => 'past_due']);
    withHistory($this);

    // Where the subscribed middleware sends them, with why.
    $response = $this->actingAs($this->user)
        ->withSession(['canoe_error' => __('canoe::messages.guard.past_due')])
        ->get('/billing');

    saveState($response, 'past-due');
});

it('renders a customer whose subscription is set to cancel', function () {
    $this->createSubscription($this->user, 'pri_pro_monthly', ['ends_at' => now()->addMonth()]);
    withHistory($this);
    $this->nextTransaction = null;

    saveState($this->actingAs($this->user)->get('/billing'), 'canceling');
});

it('renders a customer whose subscription is set to pause', function () {
    $this->createSubscription($this->user, 'pri_pro_monthly', ['paused_at' => now()->addMonth()]);
    withHistory($this);
    $this->nextTransaction = null;

    saveState($this->actingAs($this->user)->get('/billing'), 'pausing');
});

it('renders a paused customer', function () {
    $this->createSubscription($this->user, 'pri_pro_monthly', [
        'status' => 'paused',
        'paused_at' => now()->subDays(3),
    ]);
    withHistory($this);
    $this->nextTransaction = null;

    saveState($this->actingAs($this->user)->get('/billing'), 'paused');
});

it('renders a customer with account credit', function () {
    $this->createSubscription($this->user, 'pri_starter_monthly');
    withHistory($this, 1900);

    $this->nextTransaction = demoNextTransaction(1900, 1900);
    $this->creditBalances = [[
        'customer_id' => 'ctm_test_1',
        'currency_code' => 'USD',
        'balance' => ['available' => '5600', 'reserved' => '0', 'used' => '0'],
    ]];

    saveState($this->actingAs($this->user)->get('/billing'), 'credit');
});
