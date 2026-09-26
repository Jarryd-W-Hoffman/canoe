<?php

use Illuminate\Support\Arr;

/**
 * Every production deploy runs "php artisan config:cache", which var_exports
 * the merged configuration. A closure anywhere in it makes that command fail
 * outright, so the shipped config must be plain data and behaviour has to be
 * registered from a service provider instead.
 */
function payableConfig(): array
{
    return require __DIR__.'/../../config/payable.php';
}

it('ships a configuration that can be serialized', function () {
    foreach (Arr::dot(payableConfig()) as $key => $value) {
        expect($value)->not->toBeInstanceOf(
            Closure::class,
            "payable.{$key} is a closure, which breaks config:cache."
        );
    }
});

it('survives being exported the way config:cache exports it', function () {
    $exported = var_export(payableConfig(), true);

    expect(eval("return {$exported};"))->toBeArray();
});

it('describes a billable with data alone', function () {
    $billable = payableConfig()['billables']['user'];

    expect($billable)->toHaveKeys(['model', 'plans'])
        ->and($billable)->not->toHaveKey('resolver')
        ->and($billable)->not->toHaveKey('authorize')
        ->and($billable)->not->toHaveKey('check_plan_eligibility');
});

it('bills the authenticated user without a configured resolver', function () {
    config()->set('payable.billables.user', [
        'model' => Payable\Tests\User::class,
        'plans' => config('payable.billables.user.plans'),
    ]);

    $user = $this->createBillableUser();

    $response = $this->actingAs($user)->get('/billing')->assertOk();

    expect(portalPayload($response)['state'])->toBe('none');
});

it('still accepts callbacks registered from a service provider', function () {
    config()->set('payable.billables.user', [
        'model' => Payable\Tests\User::class,
        'plans' => config('payable.billables.user.plans'),
    ]);

    $owner = $this->createBillableUser();
    $other = $this->createBillableUser(['email' => 'other@example.com']);

    Payable\Payable::billable(Payable\Tests\User::class)
        ->authorizeUsing(fn ($request, $billable) => $billable->is($other));

    $this->actingAs($owner)->get('/billing/user/'.$other->getKey())->assertOk();
    $this->actingAs($owner)->get('/billing/user/'.$owner->getKey())->assertForbidden();
});
