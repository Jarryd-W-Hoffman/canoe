<?php

namespace BillKit\Plans;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Enums\BillingInterval;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates that a plan name names an offering the billable may subscribe
 * to on the requested interval.
 */
class ValidPlan implements ValidationRule
{
    /**
     * The offering the validated plan name resolved to.
     */
    protected ?PlanOffering $offering = null;

    public function __construct(
        protected Billable $billable,
        protected BillingInterval $interval = BillingInterval::Monthly,
    ) {}

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->resolve($value)) {
            $fail(__('billkit::messages.plan_not_available'));
        }
    }

    /**
     * Resolve the named plan to an offering the billable may be on.
     *
     * An archived plan is closed to new subscriptions, but a customer
     * already holding it is grandfathered in: they may stay on it and
     * change its seat count, just not move onto it from elsewhere.
     */
    protected function resolve(mixed $name): bool
    {
        if (! is_string($name) || ! $configuration = BillKit::configurationFor($this->billable)) {
            return false;
        }

        $offering = $configuration->plans()->find($this->interval, $name);

        if (! $offering || ($offering->archived() && ! $offering->is($this->billable->currentOffering()))) {
            return false;
        }

        $this->offering = $offering;

        return true;
    }

    /**
     * The offering the validated plan name resolved to.
     */
    public function offering(): ?PlanOffering
    {
        return $this->offering;
    }
}
