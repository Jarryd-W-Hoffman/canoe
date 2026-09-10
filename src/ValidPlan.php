<?php

namespace Payable;

use Illuminate\Contracts\Validation\Rule;

class ValidPlan implements Rule
{
    /**
     * The validated plan instance.
     *
     * @var \Payable\Plan|null
     */
    public $plan;

    /**
     * Create a new rule instance.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  string  $interval
     * @return void
     */
    public function __construct(
        protected $billable,
        protected $interval = 'monthly',
    ) {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (! $configuration = Payable::configurationFor($this->billable)) {
            return false;
        }

        $plan = $configuration->plans()->find($this->interval, $value);

        if (! $plan || $plan->archived() || ! $plan->priceForInterval($this->interval)) {
            return false;
        }

        $this->plan = $plan;

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'That plan is not available.';
    }

    /**
     * Get the validated plan instance.
     *
     * @return \Payable\Plan|null
     */
    public function plan()
    {
        return $this->plan;
    }
}