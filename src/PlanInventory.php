<?php

namespace Payable;

use Illuminate\Support\Collection;

class PlanInventory
{
    /**
     * Create a new plan inventory instance.
     *
     * @param  string  $model
     * @param  \Illuminate\Support\Collection  $plans
     * @return void
     */
    public function __construct(
        protected string $model,
        protected Collection $plans,
    ) {
    }

    /**
     * Create a plan inventory from the given model and plan configurations.
     *
     * @param  string  $model
     * @param  array  $plans
     * @return static
     */
    public static function create($model, $plans)
    {
        $plans = collect($plans)
            ->filter(fn (array $plan) => isset($plan['monthly_id']) || isset($plan['yearly_id']))
            ->flatMap(fn (array $plan) => Plan::fromConfig($plan))
            ->values();

        return new static($model, $plans);
    }

    /**
     * Get the plan inventory.
     *
     * @param  string|null  $interval
     * @return \Illuminate\Support\Collection
     */
    public function all($interval = null)
    {
        return $this->plans->when(
            $interval !== null,
            fn (Collection $plans) => $plans->where('interval', $interval)->values(),
        );
    }

    /**
     * Get the monthly plans.
     *
     * @return \Illuminate\Support\Collection
     */
    public function monthly()
    {
        return $this->all('monthly');
    }

    /**
     * Get the yearly plans.
     *
     * @return \Illuminate\Support\Collection
     */
    public function yearly()
    {
        return $this->all('yearly');
    }

    /**
     * Get the plans available for new subscriptions on the given interval.
     *
     * @param  string|null  $interval
     * @return \Illuminate\Support\Collection
     */
    public function available($interval = null)
    {
        return $this->all($interval)->reject(fn (Plan $plan) => $plan->archived())->values();
    }

    /**
     * Get a plan instance by interval and name.
     *
     * @param  string  $interval
     * @param  string  $name
     * @return \Payable\Plan|null
     */
    public function find($interval, $name)
    {
        return $this->all($interval)->first(fn (Plan $plan) => $plan->name === $name);
    }

    /**
     * Get the plan instance that contains the given Paddle price ID.
     *
     * @param  string  $priceId
     * @return \Payable\Plan|null
     */
    public function findPlanByPrice(string $priceId)
    {
        return $this->plans->first(function (Plan $plan) use ($priceId) {
            return $plan->monthlyId === $priceId || $plan->yearlyId === $priceId;
        });
    }

    /**
     * Determine if the given price ID belongs to a plan in the inventory.
     *
     * @param  string  $priceId
     * @return bool
     */
    public function containsPrice($priceId)
    {
        return $this->findPlanByPrice($priceId) !== null;
    }

    /**
     * Determine if the inventory is empty.
     *
     * @return bool
     */
    public function isEmpty()
    {
        return $this->plans->isEmpty();
    }

    /**
     * Determine if the inventory is not empty.
     *
     * @return bool
     */
    public function isNotEmpty()
    {
        return ! $this->isEmpty();
    }

    /**
     * Get the billable model class that owns this inventory.
     *
     * @return string
     */
    public function model()
    {
        return $this->model;
    }
}