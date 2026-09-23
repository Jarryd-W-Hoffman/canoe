<?php

use Payable\Payable;
use Payable\PlanInventory;

it('resolves the current plan for a subscribed billable', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_pro_yearly');

    expect($user->sparkPlan()->name)->toBe('Pro');
});

it('returns null sparkPlan for unsubscribed billables', function () {
    $user = $this->createBillableUser();

    expect($user->sparkPlan())->toBeNull();
});

it('counts the number of seats on the subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', ['quantity' => 4]);

    expect($user->seatCount())->toBe(4);
});

it('returns a single seat by default', function () {
    $user = $this->createBillableUser();

    expect($user->seatCount())->toBe(1);
});

it('exposes billing configuration through the billable', function () {
    $user = $this->createBillableUser();

    expect($user->seatName())->toBe('seat')
        ->and($user->chargePerSeat())->toBeFalse()
        ->and($user->pendingCheckoutId())->toBeNull()
        ->and($user->planInventory())->toBeInstanceOf(PlanInventory::class);
});

it('guesses the billable type from the model instance', function () {
    $user = $this->createBillableUser();

    expect(Payable::guessBillableType($user))->toBe('user')
        ->and(Payable::defaultBillableType())->toBe('user');
});
