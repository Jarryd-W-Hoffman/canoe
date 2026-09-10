<?php

namespace Payable;

use Illuminate\Support\Collection;

class PayableManager
{
    /**
     * The billable configurations indexed by type key.
     *
     * @var \Illuminate\Support\Collection
     */
    protected $billables;

    /**
     * Create a new Payable manager instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->billables = $this->discoverBillables();
    }

    /**
     * Discover the billable configurations from the payable config file.
     *
     * @return \Illuminate\Support\Collection
     */
    protected function discoverBillables()
    {
        return collect(config('payable.billables', []))->map(function (array $configuration, string $type) {
            return new BillableConfigurationBuilder(
                type: $type,
                model: $configuration['model'],
                plans: PlanInventory::create($configuration['model'], $configuration['plans'] ?? []),
                configuration: $configuration,
            );
        });
    }

    /**
     * Get all of the billable configurations.
     *
     * @return \Illuminate\Support\Collection
     */
    public function billables()
    {
        return $this->billables;
    }

    /**
     * Get a billable configuration builder by type key or model class.
     *
     * @param  string  $type
     * @return \Payable\BillableConfigurationBuilder|null
     */
    public function billable($type)
    {
        return $this->billables->get($this->resolveType($type));
    }

    /**
     * Get the billable configuration for the given Eloquent model.
     *
     * @param  \Illuminate\Database\Eloquent\Model|string  $model
     * @return \Payable\BillableConfigurationBuilder|null
     */
    public function billableForModel($model)
    {
        $model = is_object($model) ? get_class($model) : $model;

        return $this->billables->first(fn ($billable) => $billable->model() === $model)
            ?: $this->billables->when($this->billables->count() === 1, fn ($billables) => $billables->first())->first();
    }

    /**
     * Get the type key for the given model, guessing when only one billable exists.
     *
     * @param  \Illuminate\Database\Eloquent\Model|string  $model
     * @return string|null
     */
    public function billableTypeForModel($model)
    {
        return $this->billableForModel($model)?->type();
    }

    /**
     * Guess the billable type key from its Eloquent model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return string
     *
     * @throws \Illuminate\Support\ItemNotFoundException
     */
    public function guessBillableType($model)
    {
        return $this->billableTypeForModel($model) ?? throw new \RuntimeException(
            'Unable to determine the payable billable type for ['.get_class($model).'].'
        );
    }

    /**
     * Get the type key of the default billable.
     *
     * @return string|null
     */
    public function defaultBillableType()
    {
        return $this->billables->keys()->first();
    }

    /**
     * Get the default billable configuration builder.
     *
     * @return \Payable\BillableConfigurationBuilder|null
     */
    public function defaultBillable()
    {
        return $this->billables->first();
    }

    /**
     * Determine if any billables have been configured.
     *
     * @return bool
     */
    public function hasBillingEnabled()
    {
        return $this->billables->isNotEmpty()
            && $this->billables->contains(fn ($billable) => ! $billable->plans()->isEmpty());
    }

    /**
     * Resolve a billable type key.
     *
     * @param  string  $type
     * @return string
     */
    protected function resolveType($type)
    {
        if ($type === null) {
            return $this->defaultBillableType();
        }

        if ($this->billables->has($type)) {
            return $type;
        }

        foreach ($this->billables as $key => $billable) {
            if ($billable->model() === $type) {
                return $key;
            }
        }

        return $this->defaultBillableType();
    }
}