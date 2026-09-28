<?php

namespace BillKit\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

/**
 * A billing operation the customer asked for cannot be carried out.
 *
 * These are expected outcomes rather than faults, so they render as a
 * plain message the portal can show, with a status that says which kind:
 * 409 when the subscription is in the wrong state for the request, 422
 * when the request asks for something that is not offered, and 502 when
 * Paddle refused or could not be reached (see PaddleRequestFailed).
 */
class BillingException extends RuntimeException
{
    /**
     * The request clashes with the state the subscription is in: already
     * subscribed, nothing to cancel, and the like.
     */
    public const CONFLICT = 409;

    /**
     * The request asked for something the configuration does not offer.
     */
    public const UNPROCESSABLE = 422;

    public function __construct(
        string $message,
        protected int $status = self::UNPROCESSABLE,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function alreadySubscribed(): self
    {
        return new self('You are already subscribed.', self::CONFLICT);
    }

    public static function checkoutPending(): self
    {
        return new self('We are still confirming your last payment. Your subscription will appear shortly.', self::CONFLICT);
    }

    public static function notSubscribed(): self
    {
        return new self('You are not subscribed.', self::CONFLICT);
    }

    public static function nothingToCancel(): self
    {
        return new self('You do not have an active subscription to cancel.', self::CONFLICT);
    }

    public static function pausedSubscriptionCannotBeCanceled(): self
    {
        return new self('A paused subscription cannot be canceled at the end of its billing period.', self::CONFLICT);
    }

    public static function cancellationTimingNotAllowed(): self
    {
        return new self('That cancellation option is not available.');
    }

    public static function nothingToResume(): self
    {
        return new self('There is nothing to resume: your subscription is running as normal.', self::CONFLICT);
    }

    public static function pausingNotOffered(): self
    {
        return new self('Pausing a subscription is not available.');
    }

    public static function nothingToPause(): self
    {
        return new self('You do not have an active subscription to pause.', self::CONFLICT);
    }

    public static function alreadyPaused(): self
    {
        return new self('Your subscription is already paused, or set to pause.', self::CONFLICT);
    }

    public static function pastDueSubscriptionCannotBePaused(): self
    {
        return new self('Your last payment did not go through. Update your payment method before pausing.', self::CONFLICT);
    }

    public static function cancelingSubscriptionCannotBePaused(): self
    {
        return new self('Your subscription is set to cancel. Resume it before pausing.', self::CONFLICT);
    }

    public static function seatsNotOffered(): self
    {
        return new self('Seats can only be chosen when billing per seat.');
    }

    public static function alreadyOnPlan(): self
    {
        return new self('You are already subscribed to this plan.', self::CONFLICT);
    }

    public static function withoutBillingProfile(): self
    {
        return new self('You do not have a billing profile.', self::CONFLICT);
    }

    public static function invoiceNotAvailable(): self
    {
        return new self('Your invoice is not available for download yet. Please try again shortly.', self::CONFLICT);
    }

    public static function paymentMethodRequiresSubscription(): self
    {
        return new self('Payment methods can only be updated for active subscriptions.', self::CONFLICT);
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
