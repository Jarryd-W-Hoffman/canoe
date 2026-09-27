<?php

namespace Payable\Plans;

use Payable\Enums\BillingInterval;

/**
 * A plan paired with one billing interval: the unit a customer actually
 * subscribes to, and the unit a plan card on the portal represents.
 */
final class PlanOffering
{
    public function __construct(
        public readonly Plan $plan,
        public readonly BillingInterval $interval,
        public readonly string $priceId,
        public readonly ?string $trialPriceId = null,
    ) {}

    public function name(): string
    {
        return $this->plan->name;
    }

    public function shortDescription(): ?string
    {
        return $this->plan->shortDescription;
    }

    public function features(): FeatureList
    {
        return $this->plan->features;
    }

    public function incentive(): ?string
    {
        return $this->plan->incentive($this->interval);
    }

    /**
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return $this->plan->options();
    }

    public function option(string $key, mixed $default = null): mixed
    {
        return $this->plan->option($key, $default);
    }

    public function archived(): bool
    {
        return $this->plan->archived();
    }

    /**
     * Determine if the offering has a free trial to give an eligible customer.
     */
    public function hasTrial(): bool
    {
        return $this->trialPriceId !== null;
    }

    /**
     * The Paddle price a checkout onto this offering sells: the trial price
     * for a customer entitled to a trial, and the regular one otherwise.
     */
    public function checkoutPriceId(bool $withTrial): string
    {
        return $withTrial && $this->trialPriceId !== null ? $this->trialPriceId : $this->priceId;
    }

    /**
     * Determine if a subscription billed under the given price is on this
     * offering, whether it began with a trial or not.
     */
    public function billedUnder(?string $priceId): bool
    {
        return $priceId !== null && ($priceId === $this->priceId || $priceId === $this->trialPriceId);
    }

    /**
     * Determine if this offering is the same plan and interval as another.
     */
    public function is(?self $other): bool
    {
        return $other !== null && $other->priceId === $this->priceId;
    }
}
