<?php

namespace Payable;

class Plan
{
    /**
     * The interval of the plan instance.
     *
     * @var string
     */
    public $interval;

    /**
     * Create a new Plan instance.
     *
     * @param  string  $name
     * @param  string|null  $monthlyId
     * @param  string|null  $yearlyId
     * @param  array  $features
     * @param  string|null  $monthlyIncentive
     * @param  string|null  $yearlyIncentive
     * @param  array  $options
     * @param  bool  $archived
     * @param  string|null  $shortDescription
     * @return void
     */
    public function __construct(
        public string $name,
        public ?string $monthlyId = null,
        public ?string $yearlyId = null,
        public array $features = [],
        public ?string $monthlyIncentive = null,
        public ?string $yearlyIncentive = null,
        public array $options = [],
        public bool $archived = false,
        public ?string $shortDescription = null,
    ) {
    }

    /**
     * Create two interval-based Plan instances from the given configuration.
     *
     * @param  array  $plan
     * @param  string|null  $interval
     * @return Plan[]|Plan
     */
    public static function fromConfig(array $plan, $interval = null)
    {
        $plans = collect(['monthly', 'yearly'])
            ->filter(fn ($interval) => isset($plan["{$interval}_id"]) && ! is_null($plan["{$interval}_id"]))
            ->mapWithKeys(fn ($interval) => [
                $interval => new static(
                    name: $plan['name'],
                    monthlyId: $plan['monthly_id'] ?? null,
                    yearlyId: $plan['yearly_id'] ?? null,
                    features: $plan['features'] ?? [],
                    monthlyIncentive: $plan['monthly_incentive'] ?? null,
                    yearlyIncentive: $plan['yearly_incentive'] ?? null,
                    options: $plan['options'] ?? [],
                    archived: $plan['archived'] ?? false,
                    shortDescription: $plan['short_description'] ?? null,
                ),
            ])
            ->each(function (Plan $plan, string $interval) {
                $plan->interval = $interval;
            });

        if ($interval !== null) {
            return $plans->get($interval);
        }

        return $plans->values()->all();
    }

    /**
     * Get the Paddle price ID for the given interval.
     *
     * @param  string|null  $interval
     * @return string|null
     */
    public function priceForInterval($interval = null)
    {
        $interval = $interval ?? $this->interval;

        return $interval === 'yearly' ? $this->yearlyId : $this->monthlyId;
    }

    /**
     * Get the incentive text for the given interval.
     *
     * @param  string|null  $interval
     * @return string|null
     */
    public function incentiveForInterval($interval = null)
    {
        $interval = $interval ?? $this->interval;

        return $interval === 'yearly' ? $this->yearlyIncentive : $this->monthlyIncentive;
    }

    /**
     * Get the plan features that are available for the given interval.
     *
     * @return array
     */
    public function features()
    {
        return array_values(array_filter($this->features, function (string $feature) {
            return ! $this->featureUnavailable($feature);
        }));
    }

    /**
     * Determine if the given feature is unavailable.
     *
     * @param  string  $feature
     * @return bool
     */
    public function featureUnavailable($feature)
    {
        return str_starts_with($feature, '--');
    }

    /**
     * Determine if the given feature is available.
     *
     * @param  string  $feature
     * @return bool
     */
    public function featureAvailable($feature)
    {
        return ! $this->featureUnavailable($feature);
    }

    /**
     * Determine if the plan is archived.
     *
     * @return bool
     */
    public function archived()
    {
        return $this->archived;
    }

    /**
     * Get the plan options.
     *
     * @return array
     */
    public function options()
    {
        return $this->options;
    }

    /**
     * Get an option from the plan's options array.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function option($key, $default = null)
    {
        return $this->options[$key] ?? $default;
    }
}