<?php

namespace BillKit\Services;

use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\TransactionRepository;
use BillKit\Contracts\Services\InvoiceService as InvoiceServiceContract;
use BillKit\Exceptions\BillingException;
use BillKit\Exceptions\PaddleRequestFailed;
use BillKit\Paddle\PaddleGateway;
use BillKit\Portal\InvoicePresenter;
use BillKit\Portal\UpcomingInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as Paginated;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Laravel\Paddle\Transaction;

class InvoiceService implements InvoiceServiceContract
{
    public function __construct(
        protected TransactionRepository $transactions,
        protected InvoicePresenter $presenter,
        protected PaddleGateway $paddle,
        protected int $perPage = 5,
    ) {}

    /**
     * A page of the billable's invoices, newest first.
     *
     * The upcoming invoice is pinned above them and occupies a real slot
     * on the first page, so it counts toward the total and every later
     * page is offset by the slot it took.
     *
     * @return Paginated<int, array<string, mixed>>
     */
    public function historyFor(Billable $billable, string $type, ?UpcomingInvoice $upcoming = null): Paginated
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
            ->map(fn (Transaction $transaction) => $this->presenter->present($transaction, $billable, $type))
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
     * @throws BillingException
     */
    public function downloadUrlFor(Billable $billable, int|string $transactionId): string
    {
        $transaction = $this->transactions->findOrFail($billable, $transactionId);

        $url = PaddleRequestFailed::translating(
            'Your invoice is not available for download yet. Please try again shortly.',
            fn () => $this->paddle->invoicePdf($transaction),
        );

        return $url ?? throw BillingException::invoiceNotAvailable();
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
}
