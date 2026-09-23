<?php

namespace Payable\Plans;

use Illuminate\Support\Collection;
use Payable\Enums\BillingInterval;

/**
 * A plan as the application defines it: a named product with a price for
 * each billing interval it is offered on.
 *
 * A plan is not itself purchasable — a customer subscribes to one of its
 * offerings, which pairs the plan with a single interval and price.
 */
final class Plan
{
    /**
     * @param  array<string, string>  $prices  Paddle price IDs keyed by interval.
     * @param  array<string, string|null>  $incentives  Incentive copy keyed by interval.
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        public readonly string $name,
        private readonly array $prices,
        public readonly ?string $shortDescription = null,
        public readonly FeatureList $features = new FeatureList,
        private readonly array $incentives = [],
        private readonly array $options = [],
        public readonly bool $archived = false,
    ) {}

    /**
     * Build a plan from its configuration array.
     *
     * Returns null for a plan that has no price on any interval, since it
     * can never be subscribed to.
     *
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(array $config): ?self
    {
        $prices = [];
        $incentives = [];

        foreach (BillingInterval::cases() as $interval) {
            if ($priceId = $config[$interval->priceKey()] ?? null) {
                $prices[$interval->value] = $priceId;
            }

            $incentives[$interval->value] = $config[$interval->incentiveKey()] ?? null;
        }

        if ($prices === []) {
            return null;
        }

        return new self(
            name: $config['name'],
            prices: $prices,
            shortDescription: $config['short_description'] ?? null,
            features: FeatureList::fromConfig($config['features'] ?? []),
            incentives: $incentives,
            options: $config['options'] ?? [],
            archived: (bool) ($config['archived'] ?? false),
        );
    }

    /**
     * The Paddle price ID for the given interval.
     */
    public function priceId(BillingInterval $interval): ?string
    {
        return $this->prices[$interval->value] ?? null;
    }

    /**
     * The incentive copy advertised for the given interval.
     */
    public function incentive(BillingInterval $interval): ?string
    {
        return $this->incentives[$interval->value] ?? null;
    }

    /**
     * Determine if the plan is offered on the given interval.
     */
    public function offeredOn(BillingInterval $interval): bool
    {
        return $this->priceId($interval) !== null;
    }

    /**
     * The plan's offering for the given interval, if it is offered at all.
     */
    public function offering(BillingInterval $interval): ?PlanOffering
    {
        $priceId = $this->priceId($interval);

        return $priceId === null ? null : new PlanOffering($this, $interval, $priceId);
    }

    /**
     * Every interval this plan is offered on.
     *
     * @return Collection<int, PlanOffering>
     */
    public function offerings(): Collection
    {
        return collect(BillingInterval::cases())
            ->map(fn (BillingInterval $interval) => $this->offering($interval))
            ->filter()
            ->values();
    }

    /**
     * The interval the given Paddle price ID is billed on, if it is ours.
     */
    public function intervalFor(string $priceId): ?BillingInterval
    {
        $interval = array_search($priceId, $this->prices, strict: true);

        return $interval === false ? null : BillingInterval::from($interval);
    }

    /**
     * Determine if the given Paddle price ID belongs to this plan.
     */
    public function hasPriceId(string $priceId): bool
    {
        return in_array($priceId, $this->prices, strict: true);
    }

    /**
     * The arbitrary options configured on the plan.
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return $this->options;
    }

    /**
     * Get one of the plan's configured options.
     */
    public function option(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    /**
     * Determine if the plan is hidden from new subscriptions.
     */
    public function archived(): bool
    {
        return $this->archived;
    }
}
