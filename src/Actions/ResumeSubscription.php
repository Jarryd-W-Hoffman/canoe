<?php

namespace Payable\Actions;

use Illuminate\Database\Eloquent\Model;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;

/**
 * Call off a cancelation that has not yet taken effect.
 */
class ResumeSubscription
{
    /**
     * @throws BillingException
     */
    public function __invoke(Model $billable): void
    {
        $subscription = $billable->subscription();

        if (! $subscription?->onGracePeriod()) {
            throw BillingException::nothingToResume();
        }

        PaddleRequestFailed::translating(
            'We are unable to resume your subscription right now.',
            fn () => $subscription->stopCancelation(),
        );
    }
}
