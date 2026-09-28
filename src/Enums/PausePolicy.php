<?php

namespace BillKit\Enums;

/**
 * Whether, and how, the portal lets a customer pause their subscription.
 *
 * Offering a pause is a decision about the business — it keeps a customer
 * who would otherwise cancel, at the cost of their revenue while paused —
 * so BillKit takes it from configuration and offers none by default.
 */
enum PausePolicy: string
{
    /** Customers cannot pause. */
    case Off = 'off';

    /** The subscription pauses when the period the customer paid for ends. */
    case EndOfPeriod = 'end_of_period';

    /** The subscription pauses as soon as the customer asks. */
    case Immediately = 'immediately';

    /**
     * Resolve a policy from configuration. Anything unrecognised offers no
     * pause, since pausing costs revenue and should never happen by mistake.
     */
    public static function parse(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return is_string($value) ? self::tryFrom($value) ?? self::Off : self::Off;
    }

    public function allowsPausing(): bool
    {
        return $this !== self::Off;
    }

    public function isImmediate(): bool
    {
        return $this === self::Immediately;
    }
}
