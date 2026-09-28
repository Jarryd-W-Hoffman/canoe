<?php

namespace BillKit\Contracts\Services;

use BillKit\Contracts\Billable;
use BillKit\Exceptions\BillingException;
use BillKit\Portal\PaymentMethod;

/**
 * Reports and updates the payment method a subscription is billed on.
 */
interface PaymentMethodService
{
    /**
     * The payment method the billable's subscription will be billed on.
     */
    public function currentFor(Billable $billable): PaymentMethod;

    /**
     * Open a checkout that captures a new payment method.
     *
     * @return array<string, mixed> The Paddle.js checkout configuration.
     *
     * @throws BillingException
     */
    public function startUpdate(Billable $billable): array;
}
