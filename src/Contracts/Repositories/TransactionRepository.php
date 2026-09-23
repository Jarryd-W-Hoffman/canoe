<?php

namespace Payable\Contracts\Repositories;

use Illuminate\Support\Collection;
use Laravel\Paddle\Transaction;
use Payable\Contracts\Billable;

/**
 * Access to the transactions Cashier keeps for a billable.
 */
interface TransactionRepository
{
    /**
     * How many invoices the billable has been issued.
     */
    public function countInvoices(Billable $billable): int;

    /**
     * A page of the billable's invoices, newest first.
     *
     * @return Collection<int, Transaction>
     */
    public function invoices(Billable $billable, int $offset, int $limit): Collection;

    /**
     * One of the billable's transactions, or a 404 if it is not theirs.
     */
    public function findOrFail(Billable $billable, int|string $id): Transaction;
}
