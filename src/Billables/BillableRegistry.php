<?php

namespace BillKit\Billables;

use BillKit\Contracts\Billable;
use BillKit\HasBilling;
use BillKit\Plans\PlanInventory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * The billable types the application has configured, indexed by type key.
 */
class BillableRegistry
{
    /**
     * @var Collection<string, BillableConfiguration>
     */
    protected Collection $billables;

    public function __construct()
    {
        $this->billables = $this->discover();
    }

    /**
     * Build a configuration for each billable in the config file.
     *
     * @return Collection<string, BillableConfiguration>
     */
    protected function discover(): Collection
    {
        /** @var array<string, array<string, mixed>> $billables */
        $billables = config('billkit.billables', []);

        return collect($billables)
            ->each(fn (array $configuration, string $type) => $this->assertBillable($configuration['model'], $type))
            ->map(fn (array $configuration, string $type) => new BillableConfiguration(
                type: $type,
                model: $configuration['model'],
                plans: PlanInventory::fromConfig($configuration['model'], $configuration['plans'] ?? []),
                configuration: $configuration,
            ));
    }

    /**
     * Fail loudly when a configured model cannot actually be billed.
     *
     * Catching this at boot beats letting it surface as an undefined
     * method call on the first request that touches the portal.
     *
     * @throws RuntimeException
     */
    protected function assertBillable(string $model, string $type): void
    {
        if (is_subclass_of($model, Billable::class)) {
            return;
        }

        throw new RuntimeException(sprintf(
            'The billable [%s] configured for [billkit.billables.%s] must implement [%s]. %s',
            $model,
            $type,
            Billable::class,
            $this->usesBillableTrait($model)
                ? 'It already uses the ['.HasBilling::class.'] trait, so it only needs to declare the interface: '
                    .'class '.class_basename($model).' extends ... implements \\'.Billable::class.'.'
                : 'Add the ['.HasBilling::class.'] trait to it and declare the interface.',
        ));
    }

    /**
     * Determine if the model already has the behaviour the contract names.
     */
    protected function usesBillableTrait(string $model): bool
    {
        return class_exists($model)
            && in_array(HasBilling::class, class_uses_recursive($model), true);
    }

    /**
     * @return Collection<string, BillableConfiguration>
     */
    public function billables(): Collection
    {
        return $this->billables;
    }

    /**
     * Get a billable configuration by type key or model class.
     *
     * An unknown type resolves to nothing rather than to the default
     * billable: falling back would serve one billable's portal under
     * another's URL.
     */
    public function billable(?string $type = null): ?BillableConfiguration
    {
        $type ??= $this->defaultBillableType();

        return $type === null
            ? null
            : $this->billables->get($type) ?? $this->billableForModelClass($type);
    }

    /**
     * Get the configuration governing the given model.
     *
     * An application billing a single type gets that type's configuration
     * whatever model it asks about, since there is nothing else it could
     * mean.
     */
    public function billableForModel(Billable|Model|string $model): ?BillableConfiguration
    {
        $class = is_object($model) ? $model::class : $model;

        return $this->billableForModelClass($class)
            ?? ($this->billables->count() === 1 ? $this->billables->first() : null);
    }

    /**
     * Get the configuration declared for exactly the given model class.
     */
    protected function billableForModelClass(string $class): ?BillableConfiguration
    {
        return $this->billables->first(
            fn (BillableConfiguration $billable) => $billable->model() === $class
        );
    }

    /**
     * The type key governing the given model, if one can be determined.
     */
    public function billableTypeForModel(Billable|Model|string $model): ?string
    {
        return $this->billableForModel($model)?->type();
    }

    /**
     * The type key governing the given model.
     *
     * @throws RuntimeException
     */
    public function guessBillableType(Billable|Model $model): string
    {
        return $this->billableTypeForModel($model) ?? throw new RuntimeException(
            'Unable to determine the BillKit billable type for ['.$model::class.'].'
        );
    }

    /**
     * The type key of the first configured billable.
     */
    public function defaultBillableType(): ?string
    {
        return $this->billables->keys()->first();
    }

    /**
     * The first configured billable.
     */
    public function defaultBillable(): ?BillableConfiguration
    {
        return $this->billables->first();
    }

    /**
     * Determine if any configured billable has plans to sell.
     */
    public function hasBillingEnabled(): bool
    {
        return $this->billables->contains(
            fn (BillableConfiguration $billable) => $billable->plans()->isNotEmpty()
        );
    }
}
