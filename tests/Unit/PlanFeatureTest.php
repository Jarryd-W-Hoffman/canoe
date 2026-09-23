<?php

use Payable\Plan;

it('strips only the unavailable marker from a feature label', function () {
    $plan = Plan::fromConfig([
        'name' => 'Pro',
        'monthly_id' => 'pri_pro_monthly',
        'features' => ['Projects', '-- -Premium support', '--  Spaced label'],
    ], 'monthly');

    expect($plan->unavailableFeatures())->toBe(['-Premium support', 'Spaced label']);
});
