<?php

namespace BillKit\Tests;

use BillKit\BillKitServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Paddle\Customer;
use Laravel\Paddle\Subscription;
use Laravel\Paddle\SubscriptionItem;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected int $customerCounter = 0;

    protected array $paymentMethods = [];

    /**
     * The customer's credit balances, one per currency, as Paddle lists them.
     */
    protected array $creditBalances = [];

    /**
     * Paddle's prices, keyed by ID, as the prices endpoint returns them.
     */
    protected array $paddlePrices = [];

    protected array $paymentMethodTransactions = [];

    protected ?array $nextTransaction = null;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->fakesPaddle()) {
            $this->fakePaddle();
        }
    }

    /**
     * Change how a price is set up at Paddle, as the prices fake reports it.
     */
    protected function changePaddlePrice(string $id, array $changes): void
    {
        $this->paddlePrices[$id] = array_replace($this->paddlePrices[$id] ?? [], $changes);
    }

    /**
     * Bill the user billable per seat, or not.
     */
    protected function billPerSeat(bool $enabled = true): void
    {
        config()->set('billkit.billables.user.charge_per_seat', $enabled);

        $this->app->forgetInstance(\BillKit\Billables\BillableRegistry::class);
    }

    /**
     * Whether Paddle is faked. Only the sandbox suite talks to the real one.
     */
    protected function fakesPaddle(): bool
    {
        return true;
    }

    protected function getPackageProviders($app)
    {
        return [BillKitServiceProvider::class];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('app.key', 'base64:Nc9mAbsO70xRg1Y2pUBlOlDQyfdjPXzK9NwOLHMJC0s=');
        $app['config']->set('app.debug', true);

        $app['config']->set('cashier.sandbox', true);
        $app['config']->set('cashier.api_key', 'test_api_key');
        $app['config']->set('cashier.client_side_token', 'test_token');
        $app['config']->set('cashier.currency', 'USD');
        $app['config']->set('cashier.currency_locale', 'en');

        $app['config']->set('billkit.path', 'billing');
        $app['config']->set('billkit.middleware', ['web', 'auth']);
        $app['config']->set('billkit.billables', [
            'user' => [
                'model' => User::class,
                'resolver' => fn ($request) => $request->user(),
                'authorize' => fn ($request, $billable) => $request->user()?->getKey() === $billable->getKey(),
                'dashboard_url' => '/home',
                'seat_name' => 'seat',
                'charge_per_seat' => false,
                'plans' => [
                    [
                        'name' => 'Starter',
                        'short_description' => 'Everything you need to get started.',
                        'monthly_id' => 'pri_starter_monthly',
                        'monthly_trial_id' => 'pri_starter_monthly_trial',
                        'yearly_id' => 'pri_starter_yearly',
                        'monthly_incentive' => '7-day free trial',
                        'yearly_incentive' => 'Save 20%',
                        'features' => ['1 project', '--Support'],
                    ],
                    [
                        'name' => 'Pro',
                        'short_description' => 'For growing teams.',
                        'monthly_id' => 'pri_pro_monthly',
                        'yearly_id' => 'pri_pro_yearly',
                        'features' => ['Unlimited projects', 'Support'],
                    ],
                ],
            ],
        ]);
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(realpath(__DIR__.'/../vendor/orchestra/testbench-core/laravel/migrations'));
        $this->loadMigrationsFrom(__DIR__.'/../vendor/laravel/cashier-paddle/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function defineRoutes($router)
    {
        $router->get('login', fn () => 'login')->name('login');
    }

    /**
     * Fake every outbound Paddle API call with predictable responses.
     */
    protected function fakePaddle()
    {
        Http::fake($this->paddleFakeTable());
    }

    /**
     * Fake Paddle with the given responses in front of the usual ones.
     *
     * The fakes registered in setUp answer every request first, so a test
     * that calls Http::fake() again is never heard: its responses sit
     * behind ones that already match. This starts again from a fresh
     * client, with the overrides checked before the rest of the table.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function fakePaddleWith(array $overrides): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory(app('events')));

        // A union rather than array_merge(): a key shared with the table
        // must keep the override's response, and its place at the front.
        Http::fake($overrides + $this->paddleFakeTable());
    }

    /**
     * The Paddle API fake table.
     *
     * @return array
     */
    protected function paddleFakeTable()
    {
        return [

            // List the subscription's completed payment method change transactions.
            'sandbox-api.paddle.com/transactions*' => function (HttpRequest $request) {
                $data = $this->paymentMethodTransactions;

                if ($request['origin'] ?? null) {
                    $data = array_values(array_filter($data, fn ($t) => ($t['origin'] ?? null) === $request['origin']));
                }

                return Http::response(['data' => $data]);
            },

            // Get a price. An unknown ID is answered as Paddle answers it.
            'sandbox-api.paddle.com/prices/*' => function (HttpRequest $request) {
                $id = rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));

                return isset($this->paddlePrices[$id])
                    ? Http::response(['data' => $this->paddlePrices[$id]])
                    : Http::response(['error' => ['type' => 'request_error', 'code' => 'entity_not_found', 'detail' => "Price {$id} not found."]], 404);
            },

            // List the customer's credit balances.
            'sandbox-api.paddle.com/customers/*/credit-balances' => function () {
                return Http::response(['data' => $this->creditBalances]);
            },

            // List the customer's saved payment methods.
            'sandbox-api.paddle.com/customers/*/payment-methods' => function () {
                return Http::response(['data' => $this->paymentMethods]);
            },

            // Find an existing customer by email (checks $customerAfterCreation).
            'sandbox-api.paddle.com/customers?*' => Http::response(['data' => []]),

            // Create a customer.
            'sandbox-api.paddle.com/customers' => function (HttpRequest $request) {
                $this->customerCounter++;

                return Http::response(['data' => [
                    'id' => 'ctm_test_'.$this->customerCounter,
                    'name' => $request['name'] ?? '',
                    'email' => $request['email'],
                ]]);
            },

            // Price previews used to render plan pricing.
            'sandbox-api.paddle.com/pricing-preview' => function (HttpRequest $request) {
                $items = is_array($request['items']) ? $request['items'] : [];

                return Http::response(['data' => [
                    'details' => [
                        'line_items' => array_map(function ($item) {
                            $amount = in_array($item['price_id'], ['pri_starter_monthly', 'pri_starter_monthly_trial'], true) ? 1900 : (
                                $item['price_id'] === 'pri_starter_yearly' ? 18200 : (
                                    $item['price_id'] === 'pri_pro_monthly' ? 2900 : 27800
                                )
                            );

                            return [
                                'price' => [
                                    'id' => $item['price_id'],
                                    'unit_price' => ['amount' => (string) $amount, 'currency_code' => 'USD'],
                                    'billing_cycle' => ['interval' => 'month', 'frequency' => 1],
                                    // Only the trial price carries a trial, as Paddle
                                    // would be set up for BillKit to gate it.
                                    'trial_period' => $item['price_id'] === 'pri_starter_monthly_trial'
                                        ? ['interval' => 'day', 'frequency' => 7, 'requires_payment_method' => true]
                                        : null,
                                ],
                                'formatted_totals' => [
                                    'total' => '$'.number_format($amount / 100, 2),
                                    'subtotal' => '$'.number_format($amount / 100, 2),
                                    'tax' => '$0.00',
                                ],
                                'totals' => [
                                    'total' => $amount,
                                    'subtotal' => $amount,
                                    'tax' => 0,
                                ],
                            ];
                        }, $items),
                    ],
                ]]);
            },

            // Pause a subscription.
            'sandbox-api.paddle.com/subscriptions/*/pause' => function (HttpRequest $request) {
                // Paddle answers an immediate pause with a paused subscription
                // and a paused_at, and a scheduled one with a still-active
                // subscription and a scheduled change.
                $immediately = ($request['effective_from'] ?? null) === 'immediately';

                return Http::response(['data' => [
                    'id' => 'sub_test',
                    'status' => $immediately ? 'paused' : 'active',
                    'paused_at' => $immediately ? now()->toRfc3339String() : null,
                    'scheduled_change' => $immediately ? null : [
                        'action' => 'pause',
                        'effective_at' => now()->addDays(30)->toRfc3339String(),
                    ],
                    'items' => [[
                        'status' => 'active',
                        'quantity' => 1,
                        'price' => ['id' => 'pri_starter_monthly', 'product_id' => 'pro_test'],
                    ]],
                ]]);
            },

            // Cancel a subscription.
            'sandbox-api.paddle.com/subscriptions/*/cancel' => function (HttpRequest $request) {
                // Paddle answers an immediate cancellation with a canceled
                // subscription and a canceled_at, and a scheduled one with a
                // still-active subscription and a scheduled change.
                $immediately = ($request['effective_from'] ?? null) === 'immediately';

                return Http::response(['data' => [
                    'id' => 'sub_test',
                    'status' => $immediately ? 'canceled' : 'active',
                    'canceled_at' => $immediately ? now()->toRfc3339String() : null,
                    'scheduled_change' => $immediately ? null : [
                        'action' => 'cancel',
                        'effective_at' => now()->addDays(30)->toRfc3339String(),
                    ],
                ]]);
            },

            // Create the payment method update transaction.
            'sandbox-api.paddle.com/subscriptions/*/update-payment-method-transaction' => function () {
                return Http::response(['data' => [
                    'id' => 'txn_update_payment_method',
                    'items' => [],
                    'totals' => ['subtotal' => 0],
                ]]);
            },

            // Everything else touching subscriptions (create, swap, resume, etc.).
            'sandbox-api.paddle.com/subscriptions/*' => function (HttpRequest $request) {
                $items = is_array($request['items'] ?? null) ? $request['items'] : [
                    ['price_id' => 'pri_starter_monthly', 'quantity' => 1],
                ];

                return Http::response(['data' => [
                    'id' => 'sub_test',
                    'status' => 'active',
                    'next_billed_at' => now()->addMonth()->toRfc3339String(),
                    'scheduled_change' => $request['scheduled_change'] ?? null,
                    'paused_at' => null,
                    'next_transaction' => $this->nextTransaction,
                    'items' => array_map(fn ($item) => [
                        'status' => 'active',
                        'quantity' => $item['quantity'] ?? 1,
                        'price' => [
                            'id' => $item['price_id'],
                            'product_id' => 'pro_test',
                        ],
                    ], $items),
                ]]);
            },
        ];
    }

    protected function createBillableUser(array $attributes = [])
    {
        return User::create(array_merge([
            'name' => 'Jarryd Portela',
            'email' => 'jarryd@example.com',
            'password' => bcrypt('password'),
        ], $attributes));
    }

    protected function actingAsUser(array $attributes = [])
    {
        $user = $this->createBillableUser($attributes);

        return $this->actingAs($user);
    }

    /**
     * Give the billable the Paddle customer a checkout would have created.
     */
    protected function createCustomer($billable): Customer
    {
        if ($billable->customer) {
            return $billable->customer;
        }

        $this->customerCounter++;

        $customer = $billable->customer()->create([
            'paddle_id' => 'ctm_test_'.$this->customerCounter,
            'name' => $billable->paddleName(),
            'email' => $billable->paddleEmail(),
        ]);

        $billable->setRelation('customer', $customer);

        return $customer;
    }

    protected function createSubscription($user, string $priceId = 'pri_starter_monthly', array $overrides = [])
    {
        // Subscribing went through a checkout, which made them a customer.
        $this->createCustomer($user);

        $quantity = $overrides['quantity'] ?? 1;

        unset($overrides['quantity']);

        $subscription = Subscription::create(array_merge([
            'billable_type' => User::class,
            'billable_id' => $user->getKey(),
            'type' => Subscription::DEFAULT_TYPE,
            'paddle_id' => 'sub_test',
            'status' => 'active',
        ], $overrides));

        SubscriptionItem::create([
            'subscription_id' => $subscription->id,
            'product_id' => 'pro_test',
            'price_id' => $priceId,
            'quantity' => $quantity,
            'status' => 'active',
        ]);

        return $subscription;
    }
}
