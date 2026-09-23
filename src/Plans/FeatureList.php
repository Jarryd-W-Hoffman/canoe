<?php

namespace Payable\Plans;

use Illuminate\Support\Collection;

/**
 * @extends Collection<int, Feature>
 */
final class FeatureList extends Collection
{
    /**
     * Build a feature list from its configured string form.
     *
     * @param  array<int, string>  $features
     */
    public static function fromConfig(array $features): self
    {
        return new self(array_map(Feature::fromConfig(...), array_values($features)));
    }

    /**
     * The features included with the plan.
     */
    public function available(): self
    {
        return $this->filter(fn (Feature $feature) => $feature->available)->values();
    }

    /**
     * The features advertised as not included with the plan.
     */
    public function unavailable(): self
    {
        return $this->filter(fn (Feature $feature) => $feature->unavailable())->values();
    }

    /**
     * The labels of every feature in the list.
     *
     * @return array<int, string>
     */
    public function labels(): array
    {
        return $this->map(fn (Feature $feature) => $feature->label)->values()->all();
    }
}
