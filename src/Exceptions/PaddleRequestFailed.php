<?php

namespace Payable\Exceptions;

use Laravel\Paddle\Exceptions\PaddleException;
use Throwable;

/**
 * Paddle refused or could not serve a request made on the customer's
 * behalf. The underlying failure is reported, while the customer is shown
 * a message describing only the operation that did not complete.
 */
class PaddleRequestFailed extends BillingException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message);

        if ($previous) {
            report($previous);
        }
    }

    /**
     * Run the given Paddle call, translating its failure into this exception.
     */
    public static function translating(string $message, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (PaddleException $e) {
            throw new self($message, $e);
        }
    }
}
