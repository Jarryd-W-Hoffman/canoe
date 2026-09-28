<?php

namespace BillKit\Enums;

/**
 * How the portal lets a customer cancel.
 *
 * Whether a customer may end a subscription on the spot, rather than
 * letting it run to the end of the period they have paid for, is a
 * decision about the business rather than about billing, so BillKit takes
 * it from configuration instead of choosing.
 */
enum CancellationPolicy: string
{
    /** The subscription runs until the period the customer paid for ends. */
    case EndOfPeriod = 'end_of_period';

    /** The subscription ends as soon as the customer cancels. */
    case Immediately = 'immediately';

    /** The customer is asked which they want. */
    case CustomerChoice = 'customer_choice';

    public static function parse(mixed $value, self $default = self::EndOfPeriod): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return is_string($value) ? self::tryFrom($value) ?? $default : $default;
    }

    /**
     * The timings a customer may choose between.
     *
     * @return array<int, CancellationTiming>
     */
    public function timings(): array
    {
        return match ($this) {
            self::EndOfPeriod => [CancellationTiming::EndOfPeriod],
            self::Immediately => [CancellationTiming::Immediately],
            self::CustomerChoice => [CancellationTiming::EndOfPeriod, CancellationTiming::Immediately],
        };
    }

    /**
     * The timing used when the customer does not name one.
     */
    public function default(): CancellationTiming
    {
        return $this === self::Immediately
            ? CancellationTiming::Immediately
            : CancellationTiming::EndOfPeriod;
    }

    /**
     * Determine if the policy permits the given timing.
     */
    public function allows(CancellationTiming $timing): bool
    {
        return in_array($timing, $this->timings(), true);
    }

    /**
     * The timing values, for validating a request.
     *
     * @return array<int, string>
     */
    public function values(): array
    {
        return array_map(fn (CancellationTiming $timing) => $timing->value, $this->timings());
    }
}
