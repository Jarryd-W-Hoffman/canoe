<?php

use Payable\Portal\PaymentMethod;

it('describes a card with its brand, last four digits and expiry', function () {
    $method = PaymentMethod::fromPaddle([
        'type' => 'card',
        'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 4, 'expiry_year' => 2030],
    ]);

    expect($method->present)->toBeTrue()
        ->and($method->description)->toBe('a Visa credit card ending in 4242 that expires on 04/2030')
        ->and($method->last4)->toBe('4242')
        ->and($method->expiry)->toBe('04/2030');
});

it('falls back to a generic card label for an unknown brand', function () {
    $method = PaymentMethod::fromPaddle([
        'type' => 'card',
        'card' => ['type' => 'something_new', 'last4' => '1234', 'expiry_month' => 12, 'expiry_year' => 2029],
    ]);

    expect($method->description)->toBe('a card credit card ending in 1234 that expires on 12/2029');
});

it('describes PayPal with the account email when Paddle reports one', function () {
    expect(PaymentMethod::fromPaddle(['type' => 'paypal', 'paypal' => ['email' => 'jane@example.com']])->description)
        ->toBe('PayPal (jane@example.com)')
        ->and(PaymentMethod::fromPaddle(['type' => 'paypal', 'paypal' => []])->description)
        ->toBe('PayPal');
});

it('names the other payment method types Paddle supports', function () {
    expect(PaymentMethod::fromPaddle(['type' => 'apple_pay'])->description)->toBe('Apple Pay')
        ->and(PaymentMethod::fromPaddle(['type' => 'wechat_pay'])->description)->toBe('WeChat Pay')
        ->and(PaymentMethod::fromPaddle(['type' => 'something_new'])->description)->toBe('a saved payment method');
});

it('reports nothing on file when Paddle has no method', function () {
    $method = PaymentMethod::fromPaddle(null);

    expect($method->present)->toBeFalse()
        ->and($method->toArray())->toBe([
            'hasPaymentMethod' => false,
            'type' => null,
            'description' => null,
            'last4' => null,
            'expiry' => null,
            'email' => null,
        ]);
});
