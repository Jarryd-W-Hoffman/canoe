<?php

namespace Canoe\Repositories;

use Canoe\Contracts\Billable;
use Canoe\Contracts\Repositories\CustomerRepository;
use Laravel\Paddle\Customer;

class EloquentCustomerRepository implements CustomerRepository
{
    public function for(Billable $billable): ?Customer
    {
        return $billable->paddleCustomer();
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
