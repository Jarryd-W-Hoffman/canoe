<?php

namespace Payable\Portal;

use Illuminate\Contracts\Pagination\LengthAwarePaginator as Paginated;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Laravel\Paddle\Transaction;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\TransactionRepository;

/**
 * The billable's invoices, newest first.
 *
 * The upcoming invoice is pinned above them and occupies a real slot on
 * the first page, so it counts toward the total and every later page is
 * offset by the slot it took.
 */
class InvoiceHistory
{
    public function __construct(
        protected TransactionRepository $transactions,
        protected int $perPage = 5,
    ) {}

    public function for(Billable $billable, string $type, ?UpcomingInvoice $upcoming = null): Paginated
    {
        $page = Paginator::resolveCurrentPage();

        $total = $this->transactions->countInvoices($billable) + ($upcoming ? 1 : 0);

        $pinned = $upcoming && $page === 1;

        $invoices = $this->transactions
            ->invoices(
                $billable,
                $this->offset($page, $upcoming !== null),
                $pinned ? $this->perPage - 1 : $this->perPage,
            )
            ->map(fn (Transaction $transaction) => $this->toRow($transaction, $billable, $type))
            ->all();

        if ($pinned) {
            array_unshift($invoices, $upcoming->toListRow());
        }

        return new LengthAwarePaginator($invoices, $total, $this->perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }

    /**
     * How far into the invoices this page starts, allowing for the slot the
     * upcoming invoice took on page one.
     */
    protected function offset(int $page, bool $hasUpcoming): int
    {
        $offset = ($page - 1) * $this->perPage;

        return $hasUpcoming && $page > 1 ? $offset - 1 : $offset;
    }

    /**
     * @return array<string, mixed>
     */
    protected function toRow(Transaction $transaction, Billable $billable, string $type): array
    {
        return [
            'number' => $transaction->invoice_number,
            'total' => $transaction->total(),
            'tax' => $transaction->tax(),
            'billedAt' => $transaction->billed_at->toDateString(),
            'status' => $transaction->status,
            'downloadUrl' => route('payable.invoices.download', [
                'type' => $type,
                'id' => $billable->getKey(),
                'transaction' => $transaction->getKey(),
            ]),
        ];
    }
}
