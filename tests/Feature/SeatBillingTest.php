<?php

use BillKit\BillKit;
use BillKit\Contracts\Services\SubscriptionService;
use BillKit\Enums\BillingInterval;
use BillKit\Exceptions\BillingException;

/**
 * Seats are only billed where the billable is configured to charge per
 * seat. Anywhere else a subscription is for one, whatever the request says.
 */
it('refuses seats for a billable that is not billed per seat', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 3,
    ])->assertStatus(422)->assertJsonValidationErrors(['seats' => 'Seats can only be chosen when billing per seat.']);
});

it('refuses a seat change for a billable that is not billed per seat', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter', 'interval' => 'monthly', 'seats' => 3,
    ])->assertStatus(422)->assertJsonValidationErrors('seats');
});

it('still accepts the single seat every subscription has', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 1,
    ])->assertOk()->assertJsonPath('checkout.items.0.quantity', 1);
});

it('never checks out more than one of a plan that is not billed per seat', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $offering = BillKit::billable('user')->plans()->find(BillingInterval::Monthly, 'Pro');

    expect(fn () => app(SubscriptionService::class)->subscribe($user, $offering, 3))
        ->toThrow(BillingException::class, 'Seats can only be chosen when billing per seat.');
});

it('checks out the seats a per-seat billable asks for', function () {
    $this->billPerSeat();

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 3,
    ])->assertOk()->assertJsonPath('checkout.items.0.quantity', 3);
});
