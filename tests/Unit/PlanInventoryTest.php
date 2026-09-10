<?php

use Payable\Plan;
use Payable\PlanInventory;

it('maps a plan configuration into monthly and yearly plan instances', function () {
    $plans = PlanInventory::create(\Payable\Tests\User::class, [
        [
            'name' => 'Starter',
            'monthly_id' => 'pri_starter_monthly',
            'yearly_id' => 'pri_starter_yearly',
            'features' => ['1 project', '--Support'],
        ],
    ])->all();

    expect($plans)->toHaveCount(2)
        ->and($plans->first()->interval)->toBe('monthly')
        ->and($plans->last()->interval)->toBe('yearly')
        ->and($plans->first()->monthlyId)->toBe('pri_starter_monthly')
        ->and($plans->last()->yearlyId)->toBe('pri_starter_yearly');
});

it('creates a single instance for plans with only one price id', function () {
    $inventory = PlanInventory::create(\Payable\Tests\User::class, [
        ['name' => 'Monthly Only', 'monthly_id' => 'pri_monthly_only'],
    ]);

    expect($inventory->all())->toHaveCount(1)
        ->and($inventory->all()->first()->interval)->toBe('monthly')
        ->and($inventory->all()->first()->priceForInterval('monthly'))->toBe('pri_monthly_only')
        ->and($inventory->all()->first()->priceForInterval('yearly'))->toBeNull();
});

it('flags disabled features and archives archived plans', function () {
    $inventory = PlanInventory::create(\Payable\Tests\User::class, [
        [
            'name' => 'Legacy',
            'monthly_id' => 'pri_legacy',
            'yearly_id' => 'pri_legacy_yearly',
            'features' => ['Feature', '--Disabled'],
            'archived' => true,
        ],
    ]);

    $legacy = $inventory->all()->first();

    expect($legacy->archived())->toBeTrue()
        ->and($legacy->featureAvailable('Feature'))->toBeTrue()
        ->and($legacy->featureUnavailable('--Disabled'))->toBeTrue()
        ->and($inventory->available('monthly'))->toBeEmpty();
});

it('finds plans by interval and name or price id', function () {
    $inventory = PlanInventory::create(\Payable\Tests\User::class, [
        ['name' => 'Starter', 'monthly_id' => 'pri_starter_m', 'yearly_id' => 'pri_starter_y'],
        ['name' => 'Pro', 'monthly_id' => 'pri_pro_m', 'yearly_id' => 'pri_pro_y'],
    ]);

    expect($inventory->find('monthly', 'Pro')->priceForInterval('monthly'))->toBe('pri_pro_m')
        ->and($inventory->findPlanByPrice('pri_pro_y')->name)->toBe('Pro')
        ->and($inventory->containsPrice('pri_starter_m'))->toBeTrue()
        ->and($inventory->containsPrice('pri_unknown'))->toBeFalse();
});

it('skips plans without any price ids', function () {
    $inventory = PlanInventory::create(\Payable\Tests\User::class, [
        ['name' => 'Broken', 'features' => []],
        ['name' => 'Fine', 'monthly_id' => 'pri_fine'],
    ]);

    expect($inventory->all())->toHaveCount(1)
        ->and($inventory->all()->first()->name)->toBe('Fine')
        ->and($inventory->all()->first()->interval)->toBe('monthly');
});

it('exposes the incentive for an interval', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_m',
        'yearly_id' => 'pri_y',
        'monthly_incentive' => '7-day free trial',
        'yearly_incentive' => 'Save 20%',
    ], 'monthly');

    expect($plan->incentiveForInterval('monthly'))->toBe('7-day free trial')
        ->and($plan->incentiveForInterval('yearly'))->toBe('Save 20%')
        ->and($plan->incentiveForInterval('monthly', true))->toBe('7-day free trial');
});