<?php

use Payable\Enums\BillingInterval;
use Payable\Enums\ProrationBehavior;

it('parses a known interval', function () {
    expect(BillingInterval::parse('yearly'))->toBe(BillingInterval::Yearly)
        ->and(BillingInterval::parse(BillingInterval::Yearly))->toBe(BillingInterval::Yearly);
});

it('falls back to the given default for anything it does not know', function () {
    expect(BillingInterval::parse('weekly'))->toBe(BillingInterval::Monthly)
        ->and(BillingInterval::parse(null))->toBe(BillingInterval::Monthly)
        ->and(BillingInterval::parse(['yearly']))->toBe(BillingInterval::Monthly)
        ->and(BillingInterval::parse('weekly', BillingInterval::Yearly))->toBe(BillingInterval::Yearly)
        ->and(BillingInterval::parse('weekly', null))->toBeNull();
});

it('names the configuration keys it reads', function () {
    expect(BillingInterval::Yearly->priceKey())->toBe('yearly_id')
        ->and(BillingInterval::Yearly->incentiveKey())->toBe('yearly_incentive')
        ->and(BillingInterval::Monthly->priceKey())->toBe('monthly_id');
});

it('constrains a request to the intervals it knows', function () {
    expect(BillingInterval::rule())->toBe('in:monthly,yearly');
});

it('falls back to immediate proration for an unknown behavior', function () {
    expect(ProrationBehavior::parse('do_not_bill'))->toBe(ProrationBehavior::DoNotBill)
        ->and(ProrationBehavior::parse('nonsense'))->toBe(ProrationBehavior::ProratedImmediately)
        ->and(ProrationBehavior::parse(null))->toBe(ProrationBehavior::ProratedImmediately);
});
