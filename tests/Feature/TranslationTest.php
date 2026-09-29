<?php

use BillKit\Exceptions\BillingException;
use BillKit\Portal\PaymentMethod;
use BillKit\Portal\PricePreview;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
 * BillKit speaks the application's language. Its lines are Laravel package
 * translations under "billkit::", which an application overrides or adds
 * to in lang/vendor/billkit, exactly as it would any other package's.
 */

beforeEach(function () {
    $this->user = $this->createBillableUser();
});

/**
 * Translate some of BillKit's lines into German, as a published
 * lang/vendor/billkit/de file would.
 *
 * @param  array<string, string>  $lines
 */
function inGerman(array $lines): void
{
    app('translator')->addLines($lines, 'de', 'billkit');

    app()->setLocale('de');
}

it('sends the portal what it says, and the locale to format it for', function () {
    $props = $this->actingAs($this->user)->get('/billing')->viewData('page')['props'];

    expect($props['locale'])->toBe('en')
        ->and($props['translations']['plans']['actions']['subscribe'])->toBe('Subscribe')
        ->and($props['translations']['dialogs']['cancel']['title'])->toBe('Cancel subscription?');
});

it('sends the translation, and English for any line it leaves out', function () {
    inGerman(['portal.plans.actions.subscribe' => 'Abonnieren']);

    $props = $this->actingAs($this->user)->get('/billing')->viewData('page')['props'];

    expect($props['locale'])->toBe('de')
        ->and($props['translations']['plans']['actions']['subscribe'])->toBe('Abonnieren')
        ->and($props['translations']['plans']['heading'])->toBe('Choose your plan');
});

it('tells the customer why a request failed in their language', function () {
    inGerman(['messages.already_subscribed' => 'Sie haben bereits ein Abonnement.']);

    expect(BillingException::alreadySubscribed()->getMessage())->toBe('Sie haben bereits ein Abonnement.');
});

it('turns a customer away in their language', function () {
    inGerman(['messages.guard.not_subscribed' => 'Sie haben kein Abonnement.']);

    Route::middleware(['web', 'subscribed'])->get('/protected', fn () => 'ok');

    $this->actingAs($this->user)
        ->getJson('/protected')
        ->assertStatus(402)
        ->assertJson(['message' => 'Sie haben kein Abonnement.', 'reason' => 'not_subscribed']);
});

it('describes the payment method in their language', function () {
    inGerman([
        'messages.payment_method.card' => 'eine :brand-Kreditkarte mit der Endung :last4, gültig bis :expiry',
    ]);

    $method = PaymentMethod::fromPaddle([
        'type' => 'card',
        'card' => ['type' => 'visa', 'last4' => '4242', 'expiry_month' => 9, 'expiry_year' => 2030],
    ]);

    expect($method->toArray()['description'])->toBe('eine Visa-Kreditkarte mit der Endung 4242, gültig bis 09/2030');
});

it('names a payment method it has no brand for in the middle of a sentence', function () {
    expect(PaymentMethod::fromPaddle(['type' => 'korea_local'])->toArray()['description'])
        ->toBe('a Korean payment method')
        ->and(PaymentMethod::fromPaddle(['type' => 'something_new'])->toArray()['description'])
        ->toBe('a saved payment method');
});

it('advertises a trial in their language, in the form its length takes', function () {
    expect(PricePreview::trialLabel(['frequency' => 14, 'interval' => 'day']))->toBe('14-day free trial');

    inGerman(['messages.trial.week' => ':count Woche kostenlos|:count Wochen kostenlos']);

    expect(PricePreview::trialLabel(['frequency' => 1, 'interval' => 'week']))->toBe('1 Woche kostenlos')
        ->and(PricePreview::trialLabel(['frequency' => 2, 'interval' => 'week']))->toBe('2 Wochen kostenlos');
});

it('pluralizes the seat name for the portal', function () {
    config(['billkit.billables.user.seat_name' => 'member']);

    $seat = $this->actingAs($this->user)->get('/billing')->viewData('page')['props']['seat'];

    expect($seat['label'])->toBe('member')
        ->and($seat['plural'])->toBe('members');
});

it('publishes its translations for an application to edit', function () {
    $target = $this->app->langPath('vendor/billkit');

    File::deleteDirectory($target);

    $this->artisan('vendor:publish', ['--tag' => 'billkit-lang'])->assertSuccessful();

    expect(File::exists("{$target}/en/portal.php"))->toBeTrue()
        ->and(File::exists("{$target}/en/messages.php"))->toBeTrue();

    File::deleteDirectory($target);
});
