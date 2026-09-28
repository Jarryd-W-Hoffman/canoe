<?php

use BillKit\Enums\BillingInterval;
use BillKit\Plans\PlanInventory;
use BillKit\Tests\User;

function inventory(array $plans): PlanInventory
{
    return PlanInventory::fromConfig(User::class, $plans);
}

it('builds an offering for every interval each plan is priced on', function () {
    $inventory = inventory([
        ['name' => 'Starter', 'monthly_id' => 'pri_starter_m', 'yearly_id' => 'pri_starter_y'],
        ['name' => 'Pro', 'monthly_id' => 'pri_pro_m'],
    ]);

    expect($inventory->offerings())->toHaveCount(3)
        ->and($inventory->offerings(BillingInterval::Monthly))->toHaveCount(2)
        ->and($inventory->offerings(BillingInterval::Yearly))->toHaveCount(1)
        ->and($inventory->priceIds())->toBe(['pri_starter_m', 'pri_starter_y', 'pri_pro_m']);
});

it('discards plans that have no price at all', function () {
    $inventory = inventory([
        ['name' => 'Broken', 'features' => []],
        ['name' => 'Fine', 'monthly_id' => 'pri_fine'],
    ]);

    expect($inventory->plans())->toHaveCount(1)
        ->and($inventory->offerings()->first()->name())->toBe('Fine');
});

it('withholds archived plans from the available offerings', function () {
    $inventory = inventory([
        ['name' => 'Legacy', 'monthly_id' => 'pri_legacy', 'archived' => true],
        ['name' => 'Pro', 'monthly_id' => 'pri_pro'],
    ]);

    expect($inventory->available(BillingInterval::Monthly))->toHaveCount(1)
        ->and($inventory->available(BillingInterval::Monthly)->first()->name())->toBe('Pro')
        ->and($inventory->offerings(BillingInterval::Monthly))->toHaveCount(2);
});

it('finds an offering by name and interval', function () {
    $inventory = inventory([
        ['name' => 'Starter', 'monthly_id' => 'pri_starter_m', 'yearly_id' => 'pri_starter_y'],
        ['name' => 'Pro', 'monthly_id' => 'pri_pro_m', 'yearly_id' => 'pri_pro_y'],
    ]);

    expect($inventory->find(BillingInterval::Monthly, 'Pro')->priceId)->toBe('pri_pro_m')
        ->and($inventory->find(BillingInterval::Yearly, 'Pro')->priceId)->toBe('pri_pro_y')
        ->and($inventory->find(BillingInterval::Monthly, 'Missing'))->toBeNull();
});

it('finds the offering a price id is billed under', function () {
    $inventory = inventory([
        ['name' => 'Starter', 'monthly_id' => 'pri_starter_m', 'yearly_id' => 'pri_starter_y'],
    ]);

    $offering = $inventory->findByPriceId('pri_starter_y');

    expect($offering->name())->toBe('Starter')
        ->and($offering->interval)->toBe(BillingInterval::Yearly)
        ->and($inventory->findByPriceId('pri_unknown'))->toBeNull()
        ->and($inventory->findByPriceId(null))->toBeNull()
        ->and($inventory->containsPrice('pri_starter_m'))->toBeTrue();
});

it('is empty when nothing is configured', function () {
    expect(PlanInventory::empty(User::class)->isEmpty())->toBeTrue()
        ->and(inventory([['name' => 'Pro', 'monthly_id' => 'pri_pro']])->isNotEmpty())->toBeTrue();
});

it('previews trial prices along with the regular ones', function () {
    $inventory = PlanInventory::fromConfig('App\\Models\\User', [
        ['name' => 'Starter', 'monthly_id' => 'pri_m', 'monthly_trial_id' => 'pri_m_trial'],
    ]);

    expect($inventory->priceIds())->toBe(['pri_m', 'pri_m_trial'])
        ->and($inventory->findByPriceId('pri_m_trial')?->name())->toBe('Starter');
});
