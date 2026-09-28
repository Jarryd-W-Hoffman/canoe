<?php

namespace BillKit\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

/**
 * A billing operation the customer asked for cannot be carried out.
 *
 * These are expected outcomes rather than faults — the subscription is in
 * the wrong state, or Paddle declined the request — so they render as a
 * plain message the portal can show.
 */
class BillingException extends RuntimeException
{
    public function __construct(
        string $message,
        protected int $status = 422,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function alreadySubscribed(): self
    {
        return new self('You are already subscribed.');
    }

    public static function notSubscribed(): self
    {
        return new self('You are not subscribed.');
    }

    public static function nothingToCancel(): self
    {
        return new self('You do not have an active subscription to cancel.');
    }

    public static function pausedSubscriptionCannotBeCanceled(): self
    {
        return new self('A paused subscription cannot be canceled at the end of its billing period.');
    }

    public static function cancellationTimingNotAllowed(): self
    {
        return new self('That cancellation option is not available.');
    }

    public static function nothingToResume(): self
    {
        return new self('Your subscription is not scheduled to be canceled.');
    }

    public static function alreadyOnPlan(): self
    {
        return new self('You are already subscribed to this plan.');
    }

    public static function withoutBillingProfile(): self
    {
        return new self('You do not have a billing profile.');
    }

    public static function invoiceNotAvailable(): self
    {
        return new self('Your invoice is not available for download yet. Please try again shortly.');
    }

    public static function paymentMethodRequiresSubscription(): self
    {
        return new self('Payment methods can only be updated for active subscriptions.');
    }

    /**
     * The HTTP status the failure renders with.
     */
    public function status(): int
    {
        return $this->status;
    }

    /**
     * Keep the failure out of the error log.
     *
     * A customer asking for something their subscription cannot do is not
     * a fault in the application, so there is nothing here to report.
     */
    public function report(): void
    {
        //
    }

    /**
     * Render the failure for the portal.
     */
    public function render(Request $request): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage()], $this->status);
    }
}
