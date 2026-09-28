<?php

use Illuminate\Support\Facades\Http;

/**
 * billkit:check-prices reads each configured price from Paddle and says
 * where it is not set up as BillKit expects.
 */

/**
 * A price as Paddle returns it, set up correctly for a plan not billed per
 * seat: recurring, active, no trial, quantity fixed at one.
 */
function paddlePrice(string $id, array $overrides = []): array
{
    return array_replace_recursive([
        'id' => $id,
        'status' => 'active',
        'billing_cycle' => ['interval' => str_contains($id, 'yearly') ? 'year' : 'month', 'frequency' => 1],
        'trial_period' => null,
        'unit_price' => ['amount' => '1900', 'currency_code' => 'USD'],
        'quantity' => ['minimum' => 1, 'maximum' => 1],
    ], $overrides);
}

beforeEach(function () {
    // The test billable sells Starter, with a monthly trial price, and Pro.
    $this->paddlePrices = [
        'pri_starter_monthly' => paddlePrice('pri_starter_monthly'),
        'pri_starter_monthly_trial' => paddlePrice('pri_starter_monthly_trial', ['trial_period' => ['interval' => 'day', 'frequency' => 7]]),
        'pri_starter_yearly' => paddlePrice('pri_starter_yearly'),
        'pri_pro_monthly' => paddlePrice('pri_pro_monthly'),
        'pri_pro_yearly' => paddlePrice('pri_pro_yearly'),
    ];
});

it('passes prices that are set up as configured', function () {
    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('Checked 5 prices: 0 errors, 0 warnings.')
        ->assertExitCode(0);
});

it('fails a regular price that carries a trial', function () {
    $this->changePaddlePrice('pri_starter_monthly', ['trial_period' => ['interval' => 'day', 'frequency' => 7]]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('user › Starter › monthly_id (pri_starter_monthly) carries a 7-day trial, so every customer gets one, returning customers included. Remove it, and put the trial on a separate price as monthly_trial_id.')
        ->assertExitCode(1);
});

it('fails a trial price with no trial', function () {
    $this->changePaddlePrice('pri_starter_monthly_trial', ['trial_period' => null]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('monthly_trial_id (pri_starter_monthly_trial) has no trial period')
        ->assertExitCode(1);
});

it('fails a price that bills on the wrong interval', function () {
    $this->changePaddlePrice('pri_pro_monthly', ['billing_cycle' => ['interval' => 'year', 'frequency' => 1]]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('bills every year, but it is configured as the monthly price')
        ->assertExitCode(1);
});

it('accepts a yearly price billed every twelve months', function () {
    $this->changePaddlePrice('pri_pro_yearly', ['billing_cycle' => ['interval' => 'month', 'frequency' => 12]]);

    $this->artisan('billkit:check-prices')->assertExitCode(0);
});

it('fails a price that is archived, one-time, or missing', function (string $id, array $overrides, string $message) {
    if ($overrides === []) {
        unset($this->paddlePrices[$id]);
    } else {
        $this->changePaddlePrice($id, $overrides);
    }

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain($message)
        ->assertExitCode(1);
})->with([
    'archived' => ['pri_pro_yearly', ['status' => 'archived'], 'is archived in Paddle'],
    'one-time' => ['pri_pro_yearly', ['billing_cycle' => null], 'is a one-time price'],
    'missing' => ['pri_pro_yearly', [], 'could not be read from Paddle'],
]);

it('warns when the checkout would let a customer change the quantity of a flat plan', function () {
    $this->changePaddlePrice('pri_pro_monthly', ['quantity' => ['minimum' => 1, 'maximum' => 100]]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('lets the customer change the quantity at checkout, up to 100')
        ->expectsOutputToContain('0 errors, 1 warning.')
        ->assertExitCode(0);
});

it('fails on a warning when asked to be strict', function () {
    $this->changePaddlePrice('pri_pro_monthly', ['quantity' => ['minimum' => 1, 'maximum' => 100]]);

    $this->artisan('billkit:check-prices --strict')->assertExitCode(1);
});

it('fails a per-seat price that caps seats below max_seats', function () {
    $this->billPerSeat();

    foreach (array_keys($this->paddlePrices) as $id) {
        $this->changePaddlePrice($id, ['quantity' => ['minimum' => 1, 'maximum' => 100]]);
    }

    $this->changePaddlePrice('pri_pro_monthly', ['quantity' => ['minimum' => 1, 'maximum' => 50]]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('allows at most 50, below the 100 seats max_seats offers')
        ->expectsOutputToContain('1 error, 0 warnings.')
        ->assertExitCode(1);
});

it('warns when a trial price costs something other than its regular price', function () {
    $this->changePaddlePrice('pri_starter_monthly_trial', ['unit_price' => ['amount' => '2900', 'currency_code' => 'USD']]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('costs $29.00, but the regular monthly price costs $19.00')
        ->assertExitCode(0);
});

it('reads each price from Paddle once', function () {
    $this->artisan('billkit:check-prices')->assertExitCode(0);

    expect(collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), '/prices/'))->count())->toBe(5);
});

it('says what it needs when there are no Paddle credentials', function () {
    config(['cashier.api_key' => null]);

    $this->artisan('billkit:check-prices')
        ->expectsOutputToContain('Set PADDLE_API_KEY')
        ->assertExitCode(1);
});
