<?php

namespace Payable\Actions;

use Illuminate\Database\Eloquent\Model;
use Payable\Contracts\Actions\GeneratesCheckoutSessions;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;
use Payable\Payable;
use Payable\Plans\PlanOffering;

/**
 * Open a checkout for a billable's first subscription.
 */
class SubscribeToPlan
{
    public function __construct(
        protected GeneratesCheckoutSessions $sessions,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws BillingException
     */
    public function __invoke(Model $billable, PlanOffering $offering, int $seats = 1): array
    {
        if ($billable->subscribed()) {
            throw BillingException::alreadySubscribed();
        }

        Payable::configurationFor($billable)?->validatePlanEligibility($billable, $offering);

        return PaddleRequestFailed::translating(
            'Unable to start the checkout session.',
            fn () => $this->sessions->create($billable, $offering, $seats),
        );
    }
}
