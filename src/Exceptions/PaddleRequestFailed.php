<?php

namespace BillKit\Exceptions;

use Illuminate\Http\Client\ConnectionException;
use Laravel\Paddle\Exceptions\PaddleException;
use Throwable;

/**
 * Paddle refused or could not serve a request made on the customer's
 * behalf. The underlying failure is reported, while the customer is shown
 * a message describing only the operation that did not complete.
 */
class PaddleRequestFailed extends BillingException
{
    /**
     * Paddle, not the customer, is what failed.
     */
    public const BAD_GATEWAY = 502;

    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, self::BAD_GATEWAY, $previous);
    }

    /**
     * Run the given Paddle call, translating its failure into this exception.
     *
     * Paddle can fail two ways: by answering with an error, or by not
     * answering at all. Both are the same to the customer.
     */
    public static function translating(string $message, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (PaddleException|ConnectionException $e) {
            throw new self($message, $e);
        }
    }

    /**
     * Report what Paddle actually did, rather than the message the
     * customer was shown.
     */
    public function report(): void
    {
        if ($previous = $this->getPrevious()) {
            report($previous);
        }
    }
}
