<?php

use Payable\Enums\BillingInterval;
use Payable\Plans\PlanInventory;
use Payable\Tests\User;

it('resolves the current offering for a subscribed billable', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_pro_yearly');

    $offering = $user->currentOffering();

    expect($offering->name())->toBe('Pro')
        ->and($offering->interval)->toBe(BillingInterval::Yearly)
        ->and($offering->priceId)->toBe('pri_pro_yearly');
});

it('has no current offering while unsubscribed', function () {
    $user = $this->createBillableUser();

    expect($user->currentOffering())->toBeNull();
});

it('counts the number of seats on the subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', ['quantity' => 4]);

    expect($user->seatCount())->toBe(4);
});

it('returns a single seat by default', function () {
    expect($this->createBillableUser()->seatCount())->toBe(1);
});

it('exposes billing configuration through the billable', function () {
    $user = $this->createBillableUser();

    expect($user->seatName())->toBe('seat')
        ->and($user->chargePerSeat())->toBeFalse()
        ->and($user->planInventory())->toBeInstanceOf(PlanInventory::class)
        ->and($user->planInventory()->isNotEmpty())->toBeTrue();
});

it('guesses the billable type from the model instance', function () {
    expect(Payable\Payable::guessBillableType($this->createBillableUser()))->toBe('user')
        ->and(Payable\Payable::configurationFor(User::class)->model())->toBe(User::class);
});
