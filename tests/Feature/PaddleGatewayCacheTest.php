<?php

use BillKit\Paddle\CachingPaddleGateway;
use BillKit\Paddle\CashierPaddleGateway;
use BillKit\Paddle\PaddleGateway;
use Illuminate\Support\Facades\Http;

it('talks to Paddle directly when no cache ttl is configured', function () {
    config()->set('billkit.cache.ttl', 0);

    expect(app(PaddleGateway::class))->toBeInstanceOf(CashierPaddleGateway::class);
});

it('wraps the gateway in the caching decorator once a ttl is configured', function () {
    config()->set('billkit.cache.ttl', 60);

    expect(app(PaddleGateway::class))->toBeInstanceOf(CachingPaddleGateway::class);
});

it('previews each set of prices only once while the cache is warm', function () {
    config()->set('billkit.cache.ttl', 60);

    $user = $this->createBillableUser();

    $gateway = app(PaddleGateway::class);

    $first = $gateway->previewPrices($user, ['pri_starter_monthly'], '127.0.0.1');

    $afterFirst = count(Http::recorded());

    $second = $gateway->previewPrices($user, ['pri_starter_monthly'], '127.0.0.1');

    expect($second->toArray())->toEqual($first->toArray())
        ->and(Http::recorded())->toHaveCount($afterFirst);
});

it('previews a different set of prices separately', function () {
    config()->set('billkit.cache.ttl', 60);

    $user = $this->createBillableUser();

    $gateway = app(PaddleGateway::class);

    $gateway->previewPrices($user, ['pri_starter_monthly'], '127.0.0.1');

    $afterFirst = count(Http::recorded());

    $gateway->previewPrices($user, ['pri_pro_yearly'], '127.0.0.1');

    expect(Http::recorded())->toHaveCount($afterFirst + 1);
});

it('never caches payment methods, so a customer sees the one they just added', function () {
    config()->set('billkit.cache.ttl', 60);

    $user = $this->createBillableUser();

    $this->paymentMethods = [
        ['type' => 'card', 'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 1, 'expiry_year' => 2030]],
    ];

    $gateway = app(PaddleGateway::class);

    expect($gateway->savedPaymentMethods('ctm_test_1')[0]['card']['last4'])->toBe('4242');

    $this->paymentMethods = [
        ['type' => 'card', 'card' => ['type' => 'visa', 'last4' => '1881', 'expiry_month' => 1, 'expiry_year' => 2030]],
    ];

    expect($gateway->savedPaymentMethods('ctm_test_1')[0]['card']['last4'])->toBe('1881');
});

it('degrades to an empty answer when Paddle is unreachable', function () {
    // A saved method Paddle would report if it answered, so an empty answer
    // can only come from the failure.
    $this->paymentMethods = [
        ['type' => 'card', 'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 1, 'expiry_year' => 2030]],
    ];

    $this->fakePaddleWith([
        'sandbox-api.paddle.com/customers/*/payment-methods' => Http::response([], 500),
    ]);

    expect(app(CashierPaddleGateway::class)->savedPaymentMethods('ctm_test_1'))->toBe([]);
});

it('does not remember a price preview that came back empty', function () {
    $user = $this->createBillableUser();

    // An empty answer is how the gateway reports that Paddle failed.
    $inner = Mockery::mock(PaddleGateway::class);

    $inner->shouldReceive('previewPrices')->twice()->andReturn(collect(), collect([(object) ['id' => 'preview']]));

    $gateway = new CachingPaddleGateway($inner, cache()->store('array'), 60);

    expect($gateway->previewPrices($user, ['pri_starter_monthly']))->toBeEmpty()
        ->and($gateway->previewPrices($user, ['pri_starter_monthly']))->toHaveCount(1)
        ->and($gateway->previewPrices($user, ['pri_starter_monthly']))->toHaveCount(1);
});

it('fetches the upcoming charges again once the subscription changes', function (string $change) {
    $user = $this->createBillableUser();

    $subscription = $this->createSubscription($user);

    $inner = Mockery::mock(PaddleGateway::class);

    $inner->shouldReceive('nextTransaction')->twice()->andReturn(['id' => 'txn_before'], ['id' => 'txn_after']);

    $gateway = new CachingPaddleGateway($inner, cache()->store('array'), 60);

    expect($gateway->nextTransaction($subscription)['id'])->toBe('txn_before')
        // Unchanged, the cached answer stands.
        ->and($gateway->nextTransaction($subscription->fresh())['id'])->toBe('txn_before');

    match ($change) {
        'plan' => $subscription->items()->update(['price_id' => 'pri_pro_monthly']),
        'seats' => $subscription->items()->update(['quantity' => 4]),
        'cancellation' => $subscription->forceFill(['ends_at' => now()->addDays(20)])->save(),
        'pause' => $subscription->forceFill(['status' => 'paused', 'paused_at' => now()])->save(),
    };

    expect($gateway->nextTransaction($subscription->fresh())['id'])->toBe('txn_after');
})->with(['plan', 'seats', 'cancellation', 'pause']);
