<?php

namespace BillKit\Enums;

/**
 * @link https://developer.paddle.com/concepts/subscriptions/proration
 */
enum ProrationBehavior: string
{
    case ProratedImmediately = 'prorated_immediately';
    case ProratedNextBillingPeriod = 'prorated_next_billing_period';
    case FullImmediately = 'full_immediately';
    case FullNextBillingPeriod = 'full_next_billing_period';
    case DoNotBill = 'do_not_bill';

    /**
     * Resolve a proration behavior from a value, falling back to the default.
     */
    public static function parse(mixed $value, self $default = self::ProratedImmediately): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return is_string($value) ? self::tryFrom($value) ?? $default : $default;
    }
}
