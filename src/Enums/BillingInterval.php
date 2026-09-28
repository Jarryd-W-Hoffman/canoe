<?php

namespace BillKit\Enums;

enum BillingInterval: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    /**
     * Resolve an interval from a value, falling back to the given default.
     *
     * @return ($default is null ? self|null : self)
     */
    public static function parse(mixed $value, ?self $default = self::Monthly): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        return is_string($value)
            ? self::tryFrom($value) ?? $default
            : $default;
    }

    /**
     * The configuration key holding the Paddle price ID for this interval.
     */
    public function priceKey(): string
    {
        return "{$this->value}_id";
    }

    /**
     * The configuration key holding the Paddle price ID that carries a free
     * trial, reserved for customers who have never subscribed.
     */
    public function trialPriceKey(): string
    {
        return "{$this->value}_trial_id";
    }

    /**
     * The configuration key holding the incentive text for this interval.
     */
    public function incentiveKey(): string
    {
        return "{$this->value}_incentive";
    }

    /**
     * The human readable label for this interval.
     */
    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'monthly',
            self::Yearly => 'yearly',
        };
    }

    /**
     * The validation rule constraining a request to a known interval.
     */
    public static function rule(): string
    {
        return 'in:'.implode(',', array_column(self::cases(), 'value'));
    }
}
