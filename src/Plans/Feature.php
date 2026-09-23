<?php

namespace Payable\Plans;

use Stringable;

/**
 * A single feature bullet advertised on a plan card.
 */
final class Feature implements Stringable
{
    /**
     * The prefix marking a feature as unavailable on the plan.
     */
    public const UNAVAILABLE_PREFIX = '--';

    public function __construct(
        public readonly string $label,
        public readonly bool $available = true,
    ) {}

    /**
     * Create a feature from its configured string form.
     *
     * A feature is unavailable when its configured value opens with the
     * unavailable marker. Only the marker is removed, so a label may still
     * begin with a dash of its own.
     */
    public static function fromConfig(string $value): self
    {
        $unavailable = str_starts_with($value, self::UNAVAILABLE_PREFIX);

        return new self(
            label: trim($unavailable ? substr($value, strlen(self::UNAVAILABLE_PREFIX)) : $value),
            available: ! $unavailable,
        );
    }

    public function unavailable(): bool
    {
        return ! $this->available;
    }

    public function __toString(): string
    {
        return $this->label;
    }
}
