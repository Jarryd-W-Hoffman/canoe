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
