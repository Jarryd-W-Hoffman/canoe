<?php

namespace Payable\Actions;

use Payable\Contracts\Billable;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;

/**
 * Schedule a subscription to end when its billing period does.
 */
class CancelSubscription
{
    /**
     * @throws BillingException
     */
    public function __invoke(Billable $billable): void
    {
        $subscription = $billable->subscription();

        if (! $subscription || $subscription->canceled() || $subscription->onGracePeriod()) {
            throw BillingException::nothingToCancel();
        }

        if ($subscription->paused()) {
            throw BillingException::pausedSubscriptionCannotBeCanceled();
        }

        PaddleRequestFailed::translating(
            'We are unable to cancel your subscription right now.',
            fn () => $subscription->cancel(),
        );
    }
}
