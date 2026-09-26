<?php

namespace Payable\Repositories;

use Laravel\Paddle\Customer;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\CustomerRepository;

class EloquentCustomerRepository implements CustomerRepository
{
    public function for(Billable $billable): ?Customer
    {
        return $billable->paddleCustomer();
    }

    public function ensureExistsFor(Billable $billable): Customer
    {
        return $billable->paddleCustomer() ?? $billable->createAsCustomer();
    }

    public function exists(Billable $billable): bool
    {
        return $billable->paddleCustomer() !== null;
    }

    public function setPendingCheckout(Billable $billable, ?string $checkoutId): void
    {
        $billable->paddleCustomer()?->forceFill([
            'pending_checkout_id' => $checkoutId,
            'pending_checkout_at' => $checkoutId === null ? null : now(),
        ])->save();
    }
}
