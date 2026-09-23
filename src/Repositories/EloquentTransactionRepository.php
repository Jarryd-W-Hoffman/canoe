<?php

namespace Payable\Repositories;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Laravel\Paddle\Transaction;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\TransactionRepository;

class EloquentTransactionRepository implements TransactionRepository
{
    public function countInvoices(Billable $billable): int
    {
        return $this->invoiceQuery($billable)->count();
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function invoices(Billable $billable, int $offset, int $limit): Collection
    {
        return $this->invoiceQuery($billable)
            ->offset(max(0, $offset))
            ->limit($limit)
            ->get();
    }

    public function findOrFail(Billable $billable, int|string $id): Transaction
    {
        return $billable->transactions()->findOrFail($id);
    }

    /**
     * Only completed transactions Paddle has issued an invoice for can be
     * listed or downloaded.
     *
     * @return MorphMany<Transaction, \Illuminate\Database\Eloquent\Model>
     */
    protected function invoiceQuery(Billable $billable): MorphMany
    {
        return $billable->transactions()
            ->where('status', Transaction::STATUS_COMPLETED)
            ->whereNotNull('invoice_number')
            ->where('invoice_number', '<>', '')
            ->orderByDesc('billed_at');
    }
}
