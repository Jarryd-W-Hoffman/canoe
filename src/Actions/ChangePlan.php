<?php

namespace Payable\Actions;

use Illuminate\Database\Eloquent\Model;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;
use Payable\Payable;
use Payable\Plans\PlanOffering;

/**
 * Move an existing subscription onto a different plan, interval or seat
 * count, billing the difference according to the configured proration.
 */
class ChangePlan
{
    /**
     * @throws BillingException
     */
    public function __invoke(Model $billable, PlanOffering $offering, ?int $seats = null): void
    {
        $subscription = $billable->subscription();

        if (! $subscription?->valid()) {
            throw BillingException::notSubscribed();
        }

        Payable::configurationFor($billable)?->validatePlanEligibility($billable, $offering);

        if ($subscription->hasPrice($offering->priceId) && $seats === null) {
            throw BillingException::alreadyOnPlan();
        }

        $subscription->setProrationBehavior(Payable::prorates()->value);

        PaddleRequestFailed::translating(
            'We are unable to update your plan right now.',
            fn () => $subscription->swap(
                $seats === null ? [$offering->priceId] : [$offering->priceId => max(1, $seats)]
            ),
        );
    }
}
