<?php

use BillKit\BillKit;

/**
 * A free trial is for a customer's first subscription only.
 *
 * Paddle attaches a trial to a price, not to a customer, and will grant it
 * to anyone who checks out on that price. So the trial lives on a price of
 * its own, and BillKit only ever sells that price to a customer who has
 * never subscribed before.
 */
function subscribeTo(\BillKit\Tests\TestCase $test, $user, string $plan): Illuminate\Testing\TestResponse
{
    return $test->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => $plan,
        'interval' => 'monthly',
    ]);
}

function starterCard(array $payload): array
{
    return collect($payload['plans']['monthly'])->firstWhere('name', 'Starter');
}

it('gives a first-time customer the trial', function () {
    $user = $this->createBillableUser();

    subscribeTo($this, $user, 'Starter')
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_starter_monthly_trial');
});

it('does not give a second trial to a customer who canceled theirs', function () {
    $user = $this->createBillableUser();

    // Started the trial, then ended it on the spot.
    $this->createSubscription($user, 'pri_starter_monthly_trial', [
        'status' => 'canceled',
        'trial_ends_at' => now()->addDays(7),
        'ends_at' => now(),
    ]);

    subscribeTo($this, $user, 'Starter')
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_starter_monthly');
});

it('does not give a trial to a customer who once paid for a plan without one', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_pro_monthly', [
        'status' => 'canceled',
        'ends_at' => now(),
    ]);

    subscribeTo($this, $user, 'Starter')
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_starter_monthly');
});

it('gives the trial to a customer whose only subscription is not a BillKit plan', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_addon_monthly', ['type' => 'addon']);

    subscribeTo($this, $user, 'Starter')
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_starter_monthly_trial');
});

it('sells the regular price on a plan that has no trial', function () {
    $user = $this->createBillableUser();

    subscribeTo($this, $user, 'Pro')
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_pro_monthly');
});

it('advertises the trial to a customer who would get it', function () {
    $user = $this->createBillableUser();

    $payload = portalPayload($this->actingAs($user)->get('/billing')->assertOk());

    expect(starterCard($payload)['trial'])->toBe('7-day free trial')
        ->and(starterCard($payload)['price'])->toBe('$19.00');
});

it('does not advertise a trial to a customer who has already had a subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_pro_monthly', [
        'status' => 'canceled',
        'ends_at' => now(),
    ]);

    $payload = portalPayload($this->actingAs($user)->get('/billing')->assertOk());

    expect(starterCard($payload)['trial'])->toBeNull()
        ->and(starterCard($payload)['price'])->toBe('$19.00');
});

it('recognises a subscription on the trial price as the plan it belongs to', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly_trial', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(7),
    ]);

    $payload = portalPayload($this->actingAs($user)->get('/billing')->assertOk());

    expect($payload['currentPlan']['name'])->toBe('Starter')
        ->and($payload['currentInterval'])->toBe('monthly');
});

it('keeps a trialing subscription on its trial price when its seats change', function () {
    $this->billPerSeat();

    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly_trial', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(7),
    ]);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
        'seats' => 3,
    ])->assertOk();

    $item = $user->fresh()->subscription()->items->first();

    expect($item->price_id)->toBe('pri_starter_monthly_trial')
        ->and((int) $item->quantity)->toBe(3);
});

it('treats the trial price as the plan the customer is already on', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly_trial', [
        'status' => 'trialing',
        'trial_ends_at' => now()->addDays(7),
    ]);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
    ])
        ->assertStatus(409)
        ->assertJsonPath('message', 'You are already subscribed to this plan.');
});

/**
 * Switch trials off for the user billable, as an application does to bill
 * every customer from the first day.
 */
function disallowTrials(): void
{
    config()->set('billkit.billables.user.allow_trials', false);

    app()->forgetInstance(BillKit\Billables\BillableRegistry::class);
}

it('bills a first-time customer from the first day when trials are switched off', function () {
    disallowTrials();

    $user = $this->createBillableUser();

    subscribeTo($this, $user, 'Starter')
        ->assertOk()
        ->assertJsonPath('checkout.items.0.priceId', 'pri_starter_monthly');
});

it('advertises no trial when trials are switched off', function () {
    disallowTrials();

    $user = $this->createBillableUser();

    $payload = portalPayload($this->actingAs($user)->get('/billing')->assertOk());

    expect(starterCard($payload)['trial'])->toBeNull()
        ->and(starterCard($payload)['price'])->toBe('$19.00');
});
