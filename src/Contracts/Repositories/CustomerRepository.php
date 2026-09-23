<?php

namespace Payable\Contracts\Repositories;

use Laravel\Paddle\Customer;
use Payable\Contracts\Billable;

/**
 * Access to the Paddle customer record behind a billable.
 */
interface CustomerRepository
{
    /**
     * The Paddle customer billing the given billable, if it has one.
     */
    public function for(Billable $billable): ?Customer;

    /**
     * The Paddle customer billing the given billable, creating it when the
     * billable does not have one yet.
     */
    public function ensureExistsFor(Billable $billable): Customer;

    /**
     * Determine if the billable has a Paddle customer to bill.
     */
    public function exists(Billable $billable): bool;

    /**
     * Record the checkout the billable is waiting on, or clear it with null.
     */
    public function setPendingCheckout(Billable $billable, ?string $checkoutId): void;
}
