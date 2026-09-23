<?php

use Payable\Plans\FeatureList;

it('separates the features a plan includes from the ones it does not', function () {
    $features = FeatureList::fromConfig(['Unlimited projects', '--Priority support']);

    expect($features->available()->labels())->toBe(['Unlimited projects'])
        ->and($features->unavailable()->labels())->toBe(['Priority support']);
});

it('strips only the unavailable marker from a feature label', function () {
    $features = FeatureList::fromConfig(['-- -Premium support', '--  Spaced label']);

    expect($features->unavailable()->labels())->toBe(['-Premium support', 'Spaced label']);
});

it('trims whitespace around an available feature', function () {
    expect(FeatureList::fromConfig(['  Projects  '])->labels())->toBe(['Projects']);
});
