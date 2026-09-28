<?php

namespace BillKit\Enums;

/**
 * When a cancellation takes effect.
 */
enum CancellationTiming: string
{
    case EndOfPeriod = 'end_of_period';
    case Immediately = 'immediately';

    /**
     * Resolve a timing from a value, falling back to the given default.
     *
     * @return ($default is null ? self|null : self)
     */
    public static function parse(mixed $value, ?self $default = self::EndOfPeriod): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        return is_string($value) ? self::tryFrom($value) ?? $default : $default;
    }

    /**
     * Determine if the subscription ends the moment it is cancelled.
     */
    public function isImmediate(): bool
    {
        return $this === self::Immediately;
    }
}
