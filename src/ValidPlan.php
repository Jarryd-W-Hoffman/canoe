<?php

namespace Payable;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Payable\Enums\BillingInterval;
use Payable\Plans\PlanOffering;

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
        protected Model $billable,
        protected BillingInterval $interval = BillingInterval::Monthly,
    ) {}

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->resolve($value)) {
            $fail('That plan is not available.');
        }
    }

    /**
     * Resolve the named plan to an offering open to new subscriptions.
     */
    protected function resolve(mixed $name): bool
    {
        if (! is_string($name) || ! $configuration = Payable::configurationFor($this->billable)) {
            return false;
        }

        $offering = $configuration->plans()->find($this->interval, $name);

        if (! $offering || $offering->archived()) {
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
