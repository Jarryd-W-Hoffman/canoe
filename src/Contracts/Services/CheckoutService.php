<?php

namespace BillKit\Contracts\Services;

use BillKit\Contracts\Billable;
use BillKit\Exceptions\BillingException;
use BillKit\Plans\PlanOffering;

/**
 * Builds the checkout configurations Paddle.js opens, and tracks the
 * checkout a customer is waiting on.
 */
interface CheckoutService
{
    /**
     * The Paddle.js configuration for a checkout onto the given offering.
     *
     * The checkout sells the offering's trial price only when asked to;
     * deciding whether the billable has earned a trial is not its call.
     *
     * @return array<string, mixed>
     */
    public function sessionFor(Billable $billable, PlanOffering $offering, int $seats = 1, bool $withTrial = false): array;

    /**
     * Wait on the given checkout until Paddle confirms what came of it.
     *
     * @throws BillingException
     */
    public function recordPending(Billable $billable, string $checkoutId): void;

    /**
     * Stop waiting on whatever checkout the billable was waiting on.
     */
    public function clearPending(Billable $billable): void;

    /**
     * The checkout the billable is waiting on, if any.
     */
    public function pendingFor(Billable $billable): ?string;
}
