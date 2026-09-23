<?php

namespace Payable\Contracts\Repositories;

use Payable\Contracts\Billable;

/**
 * Access to the billable models themselves.
 */
interface BillableRepository
{
    /**
     * Find a billable of the given model class by its key.
     *
     * @param  class-string  $model
     */
    public function find(string $model, int|string $id): ?Billable;
}
