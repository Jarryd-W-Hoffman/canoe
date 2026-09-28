<?php

namespace BillKit\Plans;

/**
 * Something wrong with how a configured price is set up in Paddle.
 *
 * An error is a price that would bill customers wrongly or not at all; a
 * warning is one that works but allows something the configuration does
 * not intend.
 */
final class CatalogFinding
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    public function __construct(
        public readonly string $severity,
        public readonly string $billable,
        public readonly string $plan,
        public readonly string $price,
        public readonly string $priceId,
        public readonly string $message,
    ) {}

    public function isError(): bool
    {
        return $this->severity === self::ERROR;
    }
}
