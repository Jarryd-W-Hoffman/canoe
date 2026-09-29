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
        return new self(__('billkit::messages.already_subscribed'), self::CONFLICT);
    }

    public static function checkoutPending(): self
    {
        return new self(__('billkit::messages.checkout_pending'), self::CONFLICT);
    }

    public static function notSubscribed(): self
    {
        return new self(__('billkit::messages.not_subscribed'), self::CONFLICT);
    }

    public static function nothingToCancel(): self
    {
        return new self(__('billkit::messages.nothing_to_cancel'), self::CONFLICT);
    }

    public static function pausedSubscriptionCannotBeCanceled(): self
    {
        return new self(__('billkit::messages.paused_cannot_cancel'), self::CONFLICT);
    }

    public static function cancellationTimingNotAllowed(): self
    {
        return new self(__('billkit::messages.cancellation_timing_not_allowed'));
    }

    public static function nothingToResume(): self
    {
        return new self(__('billkit::messages.nothing_to_resume'), self::CONFLICT);
    }

    public static function pausingNotOffered(): self
    {
        return new self(__('billkit::messages.pausing_not_offered'));
    }

    public static function nothingToPause(): self
    {
        return new self(__('billkit::messages.nothing_to_pause'), self::CONFLICT);
    }

    public static function alreadyPaused(): self
    {
        return new self(__('billkit::messages.already_paused'), self::CONFLICT);
    }

    public static function pastDueSubscriptionCannotBePaused(): self
    {
        return new self(__('billkit::messages.past_due_cannot_pause'), self::CONFLICT);
    }

    public static function cancelingSubscriptionCannotBePaused(): self
    {
        return new self(__('billkit::messages.canceling_cannot_pause'), self::CONFLICT);
    }

    public static function seatsNotOffered(): self
    {
        return new self(__('billkit::messages.seats_not_offered'));
    }

    public static function alreadyOnPlan(): self
    {
        return new self(__('billkit::messages.already_on_plan'), self::CONFLICT);
    }

    public static function withoutBillingProfile(): self
    {
        return new self(__('billkit::messages.without_billing_profile'), self::CONFLICT);
    }

    public static function invoiceNotAvailable(): self
    {
        return new self(__('billkit::messages.invoice_not_available'), self::CONFLICT);
    }

    public static function paymentMethodRequiresSubscription(): self
    {
        return new self(__('billkit::messages.payment_method_requires_subscription'), self::CONFLICT);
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
