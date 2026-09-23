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
    ) {}

    /**
     * Create two interval-based Plan instances from the given configuration.
     *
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
     * The prefix marking a feature as unavailable on the plan.
     *
     * @var string
     */
    public const UNAVAILABLE_PREFIX = '--';

    /**
     * Get the labels of the features available on the plan.
     *
     * @return array
     */
    public function features()
    {
        return $this->featureLabels(fn (string $feature) => $this->featureAvailable($feature));
    }

    /**
     * Get the labels of the features that are unavailable on the plan.
     *
     * @return array
     */
    public function unavailableFeatures()
    {
        return $this->featureLabels(fn (string $feature) => $this->featureUnavailable($feature));
    }

    /**
     * Get the display labels of the features matching the given filter.
     *
     * @return array
     */
    protected function featureLabels(callable $filter)
    {
        return array_values(array_map(
            fn (string $feature) => $this->featureLabel($feature),
            array_filter($this->features, $filter)
        ));
    }

    /**
     * Get the display label for the given feature.
     *
     * Only the unavailable marker itself is removed, so a label may still
     * begin with a dash of its own.
     *
     * @param  string  $feature
     * @return string
     */
    public function featureLabel($feature)
    {
        if ($this->featureUnavailable($feature)) {
            $feature = substr($feature, strlen(static::UNAVAILABLE_PREFIX));
        }

        return trim($feature);
    }

    /**
     * Determine if the given feature is unavailable.
     *
     * @param  string  $feature
     * @return bool
     */
    public function featureUnavailable($feature)
    {
        return str_starts_with($feature, static::UNAVAILABLE_PREFIX);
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
