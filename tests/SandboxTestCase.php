<?php

namespace BillKit\Tests;

use BillKit\Paddle\PaddleGateway;
use Illuminate\Http\Request;
use Laravel\Paddle\Cashier;
use Laravel\Paddle\Http\Controllers\WebhookController;
use Laravel\Paddle\Subscription;
use RuntimeException;
use Throwable;

/**
 * Runs BillKit against Paddle's real sandbox rather than fakes.
 *
 * The rest of the suite fakes every Paddle call, which proves BillKit sends
 * what it means to and handles what it is told — but only what the fakes
 * were written to say. This suite is how BillKit finds out whether Paddle
 * agrees. It is opt-in, run with `composer test:sandbox`, and skips unless
 * these are set:
 *
 *   PADDLE_SANDBOX_API_KEY       a sandbox API key
 *   BILLKIT_SANDBOX_PRICE        a recurring monthly price, without a trial
 *   BILLKIT_SANDBOX_OTHER_PRICE  another recurring monthly price, to swap to
 *
 * Each test starts from a subscription of its own, created by issuing an
 * invoice — the one way to start a subscription without the checkout — and
 * cancels every subscription it made when it finishes.
 */
abstract class SandboxTestCase extends TestCase
{
    /**
     * The Paddle subscriptions this test created, to cancel afterwards.
     *
     * @var array<int, string>
     */
    protected array $sandboxSubscriptions = [];

    protected function setUp(): void
    {
        foreach (['PADDLE_SANDBOX_API_KEY', 'BILLKIT_SANDBOX_PRICE', 'BILLKIT_SANDBOX_OTHER_PRICE'] as $variable) {
            if (! getenv($variable)) {
                $this->markTestSkipped("Set {$variable} to run the sandbox suite.");
            }
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        foreach ($this->sandboxSubscriptions as $id) {
            try {
                Cashier::api('POST', "subscriptions/{$id}/cancel", ['effective_from' => 'immediately']);
            } catch (Throwable) {
                // Already canceled by the test itself.
            }
        }

        parent::tearDown();
    }

    protected function fakesPaddle(): bool
    {
        return false;
    }

    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('cashier.sandbox', true);
        $app['config']->set('cashier.api_key', getenv('PADDLE_SANDBOX_API_KEY'));
        $app['config']->set('cashier.webhook_secret', null);

        $app['config']->set('billkit.billables.user.plans', [
            ['name' => 'Sandbox', 'monthly_id' => getenv('BILLKIT_SANDBOX_PRICE')],
            ['name' => 'Sandbox Other', 'monthly_id' => getenv('BILLKIT_SANDBOX_OTHER_PRICE')],
        ]);
    }

    /**
     * A billable with a customer at Paddle, created the way BillKit creates one.
     */
    protected function sandboxBillable(): User
    {
        $user = $this->createBillableUser([
            'email' => 'billkit-sandbox-'.uniqid().'@example.com',
        ]);

        app(PaddleGateway::class)->createCustomer($user);

        return $user->fresh();
    }

    /**
     * Start a subscription for the billable by issuing it an invoice, and
     * record it locally as Paddle's subscription.created webhook would.
     */
    protected function subscribeByInvoice(User $user, ?string $priceId = null, int $quantity = 1): Subscription
    {
        $customerId = $user->paddleId();

        // An invoice needs a full postal address to be issued.
        $address = Cashier::api('POST', "customers/{$customerId}/addresses", [
            'country_code' => 'AU',
            'postal_code' => '3000',
            'first_line' => '1 Collins Street',
            'city' => 'Melbourne',
            'region' => 'VIC',
        ])['data'];

        $transaction = Cashier::api('POST', 'transactions', [
            'items' => [['price_id' => $priceId ?? getenv('BILLKIT_SANDBOX_PRICE'), 'quantity' => $quantity]],
            'customer_id' => $customerId,
            'address_id' => $address['id'],
            'collection_mode' => 'manual',
            'billing_details' => ['payment_terms' => ['interval' => 'day', 'frequency' => 1]],
        ])['data'];

        // Issuing the invoice is what makes Paddle create the subscription.
        Cashier::api('PATCH', "transactions/{$transaction['id']}", ['status' => 'billed']);

        $data = $this->waitFor(fn () => Cashier::api('GET', 'subscriptions', [
            'customer_id' => $customerId,
        ])['data'][0] ?? null);

        $this->sandboxSubscriptions[] = $data['id'];

        $this->deliverWebhook('subscription.created', $data);

        return $user->fresh()->subscription();
    }

    /**
     * Hand Cashier a webhook built from Paddle's real data, as Paddle would.
     *
     * @param  array<string, mixed>  $data
     */
    protected function deliverWebhook(string $event, array $data): void
    {
        app(WebhookController::class)(Request::create('/paddle/webhook', 'POST', [
            'event_type' => $event,
            'data' => $data,
        ]));
    }

    /**
     * The subscription as Paddle has it now.
     *
     * @return array<string, mixed>
     */
    protected function paddleSubscription(Subscription $subscription): array
    {
        return Cashier::api('GET', "subscriptions/{$subscription->paddle_id}")['data'];
    }

    /**
     * Retry until Paddle has caught up with a change, which can take a moment.
     *
     * @template T
     *
     * @param  callable(): (T|null)  $callback
     * @return T
     */
    protected function waitFor(callable $callback, int $seconds = 20): mixed
    {
        $deadline = time() + $seconds;

        do {
            if (($value = $callback()) !== null) {
                return $value;
            }

            sleep(1);
        } while (time() < $deadline);

        throw new RuntimeException("Paddle had not caught up after {$seconds} seconds.");
    }
}
