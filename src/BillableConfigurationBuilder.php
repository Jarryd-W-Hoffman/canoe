<?php

namespace Payable;

use Illuminate\Http\Request;

class BillableConfigurationBuilder
{
    /**
     * The billable type key (e.g. "user", "team").
     *
     * @var string
     */
    protected $type;

    /**
     * The billable model class name.
     *
     * @var string
     */
    protected $model;

    /**
     * The plan inventory for the billable.
     *
     * @var \Payable\PlanInventory
     */
    public $plans;

    /**
     * The raw billable configuration array.
     *
     * @var array
     */
    protected $configuration;

    /**
     * The callback used to resolve the billable from a request.
     *
     * @var callable|null
     */
    protected $resolver;

    /**
     * The callback used to authorize access to the billable.
     *
     * @var callable|null
     */
    protected $authorize;

    /**
     * Create a new billable configuration builder instance.
     *
     * @param  string  $type
     * @param  string  $model
     * @param  \Payable\PlanInventory  $plans
     * @param  array  $configuration
     * @return void
     */
    public function __construct($type, $model, PlanInventory $plans, array $configuration = [])
    {
        $this->type = $type;
        $this->model = $model;
        $this->plans = $plans;
        $this->configuration = $configuration;

        $this->resolver = $configuration['resolver'] ?? null;
        $this->authorize = $configuration['authorize'] ?? null;
    }

    /**
     * Get the billable type key.
     *
     * @return string
     */
    public function type()
    {
        return $this->type;
    }

    /**
     * Get the billable model class name.
     *
     * @return string
     */
    public function model()
    {
        return $this->model;
    }

    /**
     * Get the plan inventory.
     *
     * @return \Payable\PlanInventory
     */
    public function plans()
    {
        return $this->plans;
    }

    /**
     * Get the label used when billing per seat.
     *
     * @return string
     */
    public function seatName()
    {
        return $this->configuration['seat_name'] ?? 'seat';
    }

    /**
     * Determine if plans support per-seat billing.
     *
     * @return bool
     */
    public function chargePerSeat()
    {
        return (bool) ($this->configuration['charge_per_seat'] ?? false);
    }

    /**
     * Get the URL to return the user to their dashboard.
     *
     * @return string
     */
    public function dashboardUrl()
    {
        return $this->configuration['dashboard_url']
            ?? config('payable.dashboard_url')
            ?? '/dashboard';
    }

    /**
     * Set the callback used to resolve the billable from a request.
     *
     * @param  callable  $resolver
     * @return $this
     */
    public function resolveUsing(callable $resolver)
    {
        $this->resolver = $resolver;

        return $this;
    }

    /**
     * Resolve the billable from the given request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function resolve($request)
    {
        return $this->resolver
            ? call_user_func($this->resolver, $request)
            : $request->user();
    }

    /**
     * Set the callback used to authorize access to the billable.
     *
     * @param  callable  $authorize
     * @return $this
     */
    public function authorizeUsing(callable $authorize)
    {
        $this->authorize = $authorize;

        return $this;
    }

    /**
     * Determine if the given request may access the given billable.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @return bool
     */
    public function canAccess($request, $billable)
    {
        return $this->authorize
            ? call_user_func($this->authorize, $request, $billable)
            : true;
    }

    /**
     * Set the callback used to determine plan eligibility.
     *
     * @param  callable  $callback
     * @return $this
     */
    public function checkPlanEligibility(callable $callback)
    {
        $this->configuration['check_plan_eligibility'] = $callback;

        return $this;
    }

    /**
     * Get the plan eligibility check callback.
     *
     * @return callable|null
     */
    public function planEligibilityValidator()
    {
        return $this->configuration['check_plan_eligibility'] ?? null;
    }

    /**
     * Determine if the billable is eligible for the given plan.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Payable\Plan  $plan
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function validatePlanEligibility($billable, Plan $plan)
    {
        if ($validator = $this->planEligibilityValidator()) {
            return call_user_func($validator, $billable, $plan);
        }
    }
}