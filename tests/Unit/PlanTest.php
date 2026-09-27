<?php

use Payable\Enums\BillingInterval;
use Payable\Plans\Plan;

it('offers a plan on each interval it has a price for', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_starter_monthly',
        'yearly_id' => 'pri_starter_yearly',
    ]);

    expect($plan->offerings())->toHaveCount(2)
        ->and($plan->priceId(BillingInterval::Monthly))->toBe('pri_starter_monthly')
        ->and($plan->priceId(BillingInterval::Yearly))->toBe('pri_starter_yearly')
        ->and($plan->offeredOn(BillingInterval::Yearly))->toBeTrue();
});

it('offers a plan on only the intervals it is priced for', function () {
    $plan = Plan::fromConfig(['name' => 'Monthly Only', 'monthly_id' => 'pri_monthly_only']);

    expect($plan->offerings())->toHaveCount(1)
        ->and($plan->offering(BillingInterval::Monthly)->priceId)->toBe('pri_monthly_only')
        ->and($plan->offering(BillingInterval::Yearly))->toBeNull()
        ->and($plan->offeredOn(BillingInterval::Yearly))->toBeFalse();
});

it('is not a plan at all without a price on any interval', function () {
    expect(Plan::fromConfig(['name' => 'Broken', 'features' => []]))->toBeNull();
});

it('reports the interval a price id is billed on', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_m',
        'yearly_id' => 'pri_y',
    ]);

    expect($plan->intervalFor('pri_y'))->toBe(BillingInterval::Yearly)
        ->and($plan->intervalFor('pri_m'))->toBe(BillingInterval::Monthly)
        ->and($plan->intervalFor('pri_unknown'))->toBeNull()
        ->and($plan->hasPriceId('pri_m'))->toBeTrue();
});

it('advertises the incentive configured for each interval', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_m',
        'yearly_id' => 'pri_y',
        'monthly_incentive' => '7-day free trial',
        'yearly_incentive' => 'Save 20%',
    ]);

    expect($plan->offering(BillingInterval::Monthly)->incentive())->toBe('7-day free trial')
        ->and($plan->offering(BillingInterval::Yearly)->incentive())->toBe('Save 20%');
});

it('hides an archived plan from new subscriptions', function () {
    $plan = Plan::fromConfig(['name' => 'Legacy', 'monthly_id' => 'pri_legacy', 'archived' => true]);

    expect($plan->archived())->toBeTrue()
        ->and($plan->offering(BillingInterval::Monthly)->archived())->toBeTrue();
});

it('carries arbitrary options through to its offerings', function () {
    $plan = Plan::fromConfig([
        'name' => 'Pro',
        'monthly_id' => 'pri_pro',
        'options' => ['seats' => 10],
    ]);

    expect($plan->option('seats'))->toBe(10)
        ->and($plan->option('missing', 'fallback'))->toBe('fallback')
        ->and($plan->offering(BillingInterval::Monthly)->option('seats'))->toBe(10);
});

it('pairs an interval with the price that carries its free trial', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_m',
        'monthly_trial_id' => 'pri_m_trial',
        'yearly_id' => 'pri_y',
    ]);

    $monthly = $plan->offering(BillingInterval::Monthly);

    expect($monthly->hasTrial())->toBeTrue()
        ->and($monthly->checkoutPriceId(withTrial: true))->toBe('pri_m_trial')
        ->and($monthly->checkoutPriceId(withTrial: false))->toBe('pri_m')
        ->and($plan->offering(BillingInterval::Yearly)->hasTrial())->toBeFalse()
        ->and($plan->offering(BillingInterval::Yearly)->checkoutPriceId(withTrial: true))->toBe('pri_y');
});

it('knows a subscription on the trial price is on the plan', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_m',
        'monthly_trial_id' => 'pri_m_trial',
    ]);

    expect($plan->intervalFor('pri_m_trial'))->toBe(BillingInterval::Monthly)
        ->and($plan->hasPriceId('pri_m_trial'))->toBeTrue()
        ->and($plan->offering(BillingInterval::Monthly)->billedUnder('pri_m_trial'))->toBeTrue()
        ->and($plan->offering(BillingInterval::Monthly)->billedUnder('pri_other'))->toBeFalse();
});

it('ignores a trial price on an interval the plan is not sold on', function () {
    $plan = Plan::fromConfig([
        'name' => 'Starter',
        'monthly_id' => 'pri_m',
        'yearly_trial_id' => 'pri_y_trial',
    ]);

    expect($plan->offering(BillingInterval::Yearly))->toBeNull()
        ->and($plan->hasPriceId('pri_y_trial'))->toBeFalse();
});
