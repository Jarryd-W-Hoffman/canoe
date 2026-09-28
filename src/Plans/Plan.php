<?php

namespace BillKit\Plans;

use BillKit\Enums\BillingInterval;
use Illuminate\Support\Collection;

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
     * @param  array<string, string>  $trialPrices  Paddle price IDs carrying a free trial, keyed by interval.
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
        private readonly array $trialPrices = [],
        public readonly ?bool $perSeat = null,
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
        $trialPrices = [];
        $incentives = [];

        foreach (BillingInterval::cases() as $interval) {
            if ($priceId = $config[$interval->priceKey()] ?? null) {
                $prices[$interval->value] = $priceId;

                // A trial price is only a variant of the regular one, so it
                // means nothing on an interval the plan is not sold on.
                if ($trialPriceId = $config[$interval->trialPriceKey()] ?? null) {
                    $trialPrices[$interval->value] = $trialPriceId;
                }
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
            trialPrices: $trialPrices,
            // Unset follows the billable's charge_per_seat.
            perSeat: isset($config['per_seat']) ? (bool) $config['per_seat'] : null,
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
     * The Paddle price ID carrying a free trial for the given interval.
     */
    public function trialPriceId(BillingInterval $interval): ?string
    {
        return $this->trialPrices[$interval->value] ?? null;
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

        return $priceId === null
            ? null
            : new PlanOffering($this, $interval, $priceId, $this->trialPriceId($interval));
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
     *
     * A subscription that began on the trial price stays on it, so both
     * prices identify the interval.
     */
    public function intervalFor(string $priceId): ?BillingInterval
    {
        $interval = array_search($priceId, $this->prices, strict: true);

        if ($interval === false) {
            $interval = array_search($priceId, $this->trialPrices, strict: true);
        }

        return $interval === false ? null : BillingInterval::from($interval);
    }

    /**
     * Determine if the given Paddle price ID belongs to this plan.
     */
    public function hasPriceId(string $priceId): bool
    {
        return $this->intervalFor($priceId) !== null;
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
