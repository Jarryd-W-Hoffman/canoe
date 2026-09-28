<?php

use BillKit\BillKit;

it('requires an active subscription to change plans', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertStatus(409);
});

it('swaps the subscription to the requested plan', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertOk();

    $this->assertSame('pri_pro_monthly', $user->fresh()->subscription()->items->first()->price_id);
});

it('stores the seat quantity when swapping to a plan', function () {
    $this->billPerSeat();

    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
        'seats' => 3,
    ])->assertOk();

    $this->assertSame(3, (int) $user->fresh()->subscription()->items->first()->quantity);
    $this->assertSame('pri_pro_monthly', $user->fresh()->subscription()->items->first()->price_id);
});

it('rejects swapping to the current plan and interval', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
    ])
        ->assertStatus(409)
        ->assertJsonPath('message', 'You are already subscribed to this plan.');
});

it('rejects an invalid plan when swapping', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Enigma',
        'interval' => 'monthly',
    ])->assertStatus(422);
});

/**
 * Retire the Starter plan, as an application does when it stops selling a
 * plan but keeps billing the customers already on it.
 */
function archiveStarter(): void
{
    config()->set('billkit.billables.user.plans.0.archived', true);

    app()->forgetInstance(BillKit\Billables\BillableRegistry::class);
}

it('lets a customer on an archived plan change its seat count', function () {
    $this->billPerSeat();

    archiveStarter();

    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
        'seats' => 3,
    ])->assertOk();

    $item = $user->fresh()->subscription()->items->first();

    expect($item->price_id)->toBe('pri_starter_monthly')
        ->and((int) $item->quantity)->toBe(3);
});

it('does not let a customer move onto an archived plan', function () {
    archiveStarter();

    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_pro_monthly');

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
    ])->assertStatus(422)->assertJsonValidationErrors('plan');
});

it('does not let a customer onto the other interval of an archived plan they hold', function () {
    archiveStarter();

    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'yearly',
    ])->assertStatus(422)->assertJsonValidationErrors('plan');
});

it('does not sell an archived plan to a new subscriber', function () {
    archiveStarter();

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
    ])->assertStatus(422)->assertJsonValidationErrors('plan');
});
