<?php

namespace BillKit\Contracts\Repositories;

use BillKit\Contracts\Billable;
use Laravel\Paddle\Customer;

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
     * Determine if the billable has a Paddle customer to bill.
     */
    public function exists(Billable $billable): bool;

    /**
     * Record the checkout the billable is waiting on, or clear it with null.
     */
    public function setPendingCheckout(Billable $billable, ?string $checkoutId): void;
}
