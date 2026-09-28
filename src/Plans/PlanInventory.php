<?php

namespace BillKit\Plans;

use BillKit\Enums\BillingInterval;
use Illuminate\Support\Collection;

/**
 * The set of plans a billable type may subscribe to.
 */
final class PlanInventory
{
    /**
     * @param  Collection<int, Plan>  $plans
     */
    public function __construct(
        private readonly string $model,
        private readonly Collection $plans,
    ) {}

    /**
     * Build an inventory from a billable's configured plans.
     *
     * Plans without a price on any interval are discarded: they can never
     * be subscribed to, so carrying them would only invite null checks.
     *
     * @param  array<int, array<string, mixed>>  $plans
     */
    public static function fromConfig(string $model, array $plans): self
    {
        return new self($model, collect($plans)
            ->map(fn (array $plan) => Plan::fromConfig($plan))
            ->filter()
            ->values());
    }

    /**
     * An inventory offering nothing at all.
     */
    public static function empty(string $model): self
    {
        return new self($model, collect());
    }

    /**
     * @return Collection<int, Plan>
     */
    public function plans(): Collection
    {
        return $this->plans;
    }

    /**
     * Every offering in the inventory, optionally narrowed to one interval.
     *
     * @return Collection<int, PlanOffering>
     */
    public function offerings(?BillingInterval $interval = null): Collection
    {
        return $interval === null
            ? $this->plans->flatMap(fn (Plan $plan) => $plan->offerings())->values()
            : $this->plans->map(fn (Plan $plan) => $plan->offering($interval))->filter()->values();
    }

    /**
     * The offerings open to new subscriptions.
     *
     * @return Collection<int, PlanOffering>
     */
    public function available(?BillingInterval $interval = null): Collection
    {
        return $this->offerings($interval)
            ->reject(fn (PlanOffering $offering) => $offering->archived())
            ->values();
    }

    /**
     * Find an offering by the plan's name and an interval.
     */
    public function find(BillingInterval $interval, string $name): ?PlanOffering
    {
        return $this->offerings($interval)
            ->first(fn (PlanOffering $offering) => $offering->name() === $name);
    }

    /**
     * Find the offering billed under the given Paddle price ID.
     */
    public function findByPriceId(?string $priceId): ?PlanOffering
    {
        if ($priceId === null) {
            return null;
        }

        $plan = $this->plans->first(fn (Plan $plan) => $plan->hasPriceId($priceId));

        $interval = $plan?->intervalFor($priceId);

        return $interval === null ? null : $plan->offering($interval);
    }

    /**
     * Determine if the given Paddle price ID belongs to this inventory.
     */
    public function containsPrice(string $priceId): bool
    {
        return $this->findByPriceId($priceId) !== null;
    }

    /**
     * Every Paddle price ID in the inventory, trial prices included.
     *
     * @return array<int, string>
     */
    public function priceIds(): array
    {
        return $this->offerings()
            ->flatMap(fn (PlanOffering $offering) => array_filter([$offering->priceId, $offering->trialPriceId]))
            ->unique()
            ->values()
            ->all();
    }

    public function isEmpty(): bool
    {
        return $this->plans->isEmpty();
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    /**
     * The billable model class this inventory belongs to.
     */
    public function model(): string
    {
        return $this->model;
    }
}
