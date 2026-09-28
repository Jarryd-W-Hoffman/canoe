<?php

use BillKit\Contracts\Services\CheckoutService;
use BillKit\Contracts\Services\SubscriptionService;
use BillKit\Enums\BillingInterval;
use BillKit\Enums\CancellationTiming;
use BillKit\Paddle\PaddleGateway;
use BillKit\Portal\PricePreviews;
use Laravel\Paddle\Cashier;

/**
 * BillKit against Paddle's sandbox: each test asks BillKit to do something,
 * then checks what Paddle, not BillKit's own records, says happened.
 */
function offering(string $name)
{
    return BillKit\BillKit::billable('user')->plans()->find(BillingInterval::Monthly, $name);
}

it('prices the plans in the customer\'s currency', function () {
    $user = $this->sandboxBillable();

    $previews = PricePreviews::fetch(app(PaddleGateway::class), $user, $user->planInventory());

    $preview = $previews->find(getenv('BILLKIT_SANDBOX_PRICE'));

    expect($preview)->not->toBeNull()
        ->and($preview->formattedTotal)->not->toBeEmpty()
        ->and($preview->currency)->toMatch('/^[A-Z]{3}$/');
});

it('creates the Paddle customer at first checkout', function () {
    $user = $this->createBillableUser(['email' => 'billkit-sandbox-'.uniqid().'@example.com']);

    $session = app(CheckoutService::class)->sessionFor($user, offering('Sandbox'));

    $customerId = $session['checkout']->customer->id;

    expect($customerId)->toStartWith('ctm_')
        ->and(Cashier::api('GET', "customers/{$customerId}")['data']['email'])->toBe($user->email);
});

it('moves a subscription onto another plan', function () {
    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    app(SubscriptionService::class)->changePlan($user, offering('Sandbox Other'));

    expect($this->paddleSubscription($subscription)['items'][0]['price']['id'])->toBe(getenv('BILLKIT_SANDBOX_OTHER_PRICE'))
        ->and($user->fresh()->currentPriceId())->toBe(getenv('BILLKIT_SANDBOX_OTHER_PRICE'));
});

it('changes the number of seats', function () {
    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    app(SubscriptionService::class)->changePlan($user, offering('Sandbox'), 3);

    expect($this->paddleSubscription($subscription)['items'][0]['quantity'])->toBe(3)
        ->and($user->fresh()->seatCount())->toBe(3);
});

it('schedules a cancellation and calls it off again', function () {
    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    app(SubscriptionService::class)->cancel($user, CancellationTiming::EndOfPeriod);

    expect($this->paddleSubscription($subscription)['scheduled_change']['action'] ?? null)->toBe('cancel')
        ->and($subscription->fresh()->onGracePeriod())->toBeTrue();

    app(SubscriptionService::class)->resume($user->fresh());

    expect($this->paddleSubscription($subscription)['scheduled_change'])->toBeNull()
        ->and($subscription->fresh()->onGracePeriod())->toBeFalse();
});

it('cancels a subscription on the spot', function () {
    config(['billkit.cancellation' => 'immediately']);

    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    app(SubscriptionService::class)->cancel($user, CancellationTiming::Immediately);

    expect($this->paddleSubscription($subscription)['status'])->toBe('canceled')
        ->and($subscription->fresh()->canceled())->toBeTrue();
});

it('schedules a pause and calls it off again', function () {
    config(['billkit.pausing' => 'end_of_period']);

    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    app(SubscriptionService::class)->pause($user);

    expect($this->paddleSubscription($subscription)['scheduled_change']['action'] ?? null)->toBe('pause')
        ->and($subscription->fresh()->onPausedGracePeriod())->toBeTrue();

    app(SubscriptionService::class)->resume($user->fresh());

    expect($this->paddleSubscription($subscription)['scheduled_change'])->toBeNull()
        ->and($subscription->fresh()->onPausedGracePeriod())->toBeFalse();
});

it('pauses on the spot and resumes', function () {
    config(['billkit.pausing' => 'immediately']);

    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    $before = $this->paddleSubscription($subscription);

    app(SubscriptionService::class)->pause($user);

    expect($this->paddleSubscription($subscription)['status'])->toBe('paused')
        ->and($subscription->fresh()->paused())->toBeTrue();

    app(SubscriptionService::class)->resume($user->fresh());

    $after = $this->paddleSubscription($subscription);

    expect($after['status'])->toBe('active')
        ->and($subscription->fresh()->paused())->toBeFalse();

    // The portal warns that resuming starts a new billing period, charged at
    // once. That is Paddle's behaviour, so it is pinned here: if Paddle ever
    // carries the old period on instead, the warning has become untrue.
    expect($after['current_billing_period']['starts_at'])
        ->not->toBe($before['current_billing_period']['starts_at']);
});

it('bills a new period the moment a paused subscription resumes', function () {
    config(['billkit.pausing' => 'immediately']);

    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    $transactions = fn () => count(Cashier::api('GET', 'transactions', [
        'subscription_id' => $subscription->paddle_id,
    ])['data']);

    app(SubscriptionService::class)->pause($user);

    $whilePaused = $transactions();

    app(SubscriptionService::class)->resume($user->fresh());

    expect($this->waitFor(fn () => $transactions() > $whilePaused ? true : null))->toBeTrue();
});

it('checks the configured prices against Paddle', function () {
    ['prices' => $prices, 'findings' => $findings] = app(BillKit\Contracts\Services\CatalogService::class)->audit();

    $errors = array_filter($findings, fn ($finding) => $finding->isError());

    // The sandbox suite's prices are recurring monthly prices without a
    // trial, so however their quantities are set, nothing is an error.
    expect($prices)->toBe(2)
        ->and(array_map(fn ($finding) => $finding->message, $errors))->toBe([]);
});

it('reads the customer\'s credit balances', function () {
    $user = $this->sandboxBillable();

    $balances = app(PaddleGateway::class)->creditBalances($user->paddleId());

    // A new customer has no credit to spend, whatever Paddle lists for them.
    expect($balances)->toBeArray()
        ->and(BillKit\Portal\AccountCredit::fromPaddle($balances))->toBeNull();
});

it('reads the next payment Paddle has scheduled', function () {
    $user = $this->sandboxBillable();
    $subscription = $this->subscribeByInvoice($user);

    $payment = app(PaddleGateway::class)->nextPayment($subscription);

    expect($payment)->not->toBeNull()
        ->and($payment->date()->isFuture())->toBeTrue();
});
