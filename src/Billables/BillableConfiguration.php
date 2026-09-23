<?php

namespace Payable\Billables;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Payable\Plans\PlanInventory;
use Payable\Plans\PlanOffering;

class BillableConfiguration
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
     * @var PlanInventory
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
     * @return PlanInventory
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
     * @param  Request  $request
     * @return Model|null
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
     * Without an explicit authorize callback the request may only reach the
     * billable its own resolver returns, so an unconfigured billable never
     * exposes another customer's billing details.
     *
     * @param  Request  $request
     * @param  Model  $billable
     * @return bool
     */
    public function canAccess($request, $billable)
    {
        if ($this->authorize) {
            return (bool) call_user_func($this->authorize, $request, $billable);
        }

        $resolved = $this->resolve($request);

        return $resolved
            && $resolved::class === $billable::class
            && $resolved->getKey() === $billable->getKey();
    }

    /**
     * Set the callback used to determine plan eligibility.
     *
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
     * Determine if the billable is eligible for the given offering.
     *
     * @param  Model  $billable
     * @return void
     *
     * @throws ValidationException
     */
    public function validatePlanEligibility($billable, PlanOffering $offering)
    {
        if ($validator = $this->planEligibilityValidator()) {
            return call_user_func($validator, $billable, $offering);
        }
    }
}
