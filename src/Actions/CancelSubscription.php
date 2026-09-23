<?php

namespace Payable\Actions;

use Illuminate\Database\Eloquent\Model;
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
    public function __invoke(Model $billable): void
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
