<?php

/**
 * What Paddle's checkout is opened with, and how far a seat count may go,
 * are the application's to decide rather than fixed by BillKit.
 */
beforeEach(function () {
    $this->user = $this->createBillableUser();
});

function subscribeWith(array $body = [])
{
    return test()->actingAs(test()->user)->postJson('/billing/subscription', array_merge([
        'plan' => 'Pro',
        'interval' => 'monthly',
    ], $body));
}

it('opens the checkout in the application\'s language', function () {
    subscribeWith()->assertJsonPath('checkout.settings.locale', 'en');

    app()->setLocale('de');

    subscribeWith()->assertJsonPath('checkout.settings.locale', 'de');
});

it('matches the application\'s locale to the one Paddle calls it', function (string $locale, string $paddle) {
    app()->setLocale($locale);

    subscribeWith()->assertJsonPath('checkout.settings.locale', $paddle);
})->with([
    'a region Paddle does not split out' => ['de_DE', 'de'],
    'a region Paddle does' => ['pt_BR', 'pt-BR'],
    'the language of a region it does not' => ['pt_PT', 'pt'],
    'Simplified Chinese by region' => ['zh_CN', 'zh-Hans'],
    'Traditional Chinese by region' => ['zh_HK', 'zh-TW'],
    'Traditional Chinese by script, before region' => ['zh-Hant-HK', 'zh-TW'],
    'Norwegian Bokmål' => ['nb', 'no'],
    'any case' => ['PT-br', 'pt-BR'],
]);

it('opens in the fallback locale\'s language where Paddle lacks the application\'s', function () {
    config(['app.fallback_locale' => 'fr']);

    app()->setLocale('cs');

    subscribeWith()->assertJsonPath('checkout.settings.locale', 'fr');
});

it('leaves the language to Paddle when it has neither', function () {
    config(['app.fallback_locale' => 'cy']);

    app()->setLocale('cs');

    subscribeWith()->assertOk()->assertJsonMissingPath('checkout.settings.locale');
});

it('opens the checkout in the configured locale', function () {
    config(['billkit.checkout_locale' => 'de']);

    subscribeWith()->assertJsonPath('checkout.settings.locale', 'de');
});

it('leaves the language to Paddle when no locale is configured', function () {
    config(['billkit.checkout_locale' => null]);

    // Paddle then follows the customer's browser.
    subscribeWith()->assertOk()->assertJsonMissingPath('checkout.settings.locale');
});

it('opens the payment method checkout in the configured locale too', function () {
    config(['billkit.checkout_locale' => 'fr']);

    $this->createSubscription($this->user);

    $this->actingAs($this->user)->putJson('/billing/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.settings.locale', 'fr');
});

it('caps seats at 100 by default, as Paddle does', function () {
    $this->billPerSeat();

    subscribeWith(['seats' => 100])->assertOk();

    subscribeWith(['seats' => 101])->assertStatus(422)->assertJsonValidationErrors('seats');
});

it('caps seats at the maximum configured for the billable', function () {
    $this->billPerSeat();

    config(['billkit.billables.user.max_seats' => 250]);

    subscribeWith(['seats' => 250])->assertOk();

    subscribeWith(['seats' => 251])->assertStatus(422)->assertJsonValidationErrors('seats');
});

it('caps the seats a plan change asks for too', function () {
    $this->billPerSeat();

    config(['billkit.billables.user.max_seats' => 5]);

    $this->createSubscription($this->user);

    $this->actingAs($this->user)->putJson('/billing/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
        'seats' => 6,
    ])->assertStatus(422)->assertJsonValidationErrors('seats');
});

it('tells the portal how many seats it may offer', function () {
    config(['billkit.billables.user.max_seats' => 25]);

    expect(portalPayload($this->actingAs($this->user)->get('/billing'))['seat']['max'])->toBe(25);
});
