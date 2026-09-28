<?php

use BillKit\Billables\BillableConfiguration;
use BillKit\Plans\PlanInventory;
use BillKit\Tests\User;

it('offers trials unless the configuration switches them off', function () {
    $configure = fn (array $configuration) => new BillableConfiguration(
        'user', User::class, PlanInventory::empty(User::class), $configuration,
    );

    expect($configure([])->allowsTrials())->toBeTrue()
        ->and($configure(['allow_trials' => true])->allowsTrials())->toBeTrue()
        ->and($configure(['allow_trials' => false])->allowsTrials())->toBeFalse();
});

it('resolves the authenticated user only when the user is the billable', function () {
    $user = new User;

    $request = Illuminate\Http\Request::create('/billing');
    $request->setUserResolver(fn () => $user);

    $configure = fn (string $model) => new BillableConfiguration(
        'billable', $model, PlanInventory::empty($model),
    );

    // Billing users, the user is the billable. Billing teams without a
    // resolver, the user acting for a team is not the team.
    expect($configure(User::class)->resolve($request))->toBe($user)
        ->and($configure(BillKit\Tests\Team::class)->resolve($request))->toBeNull();
});
