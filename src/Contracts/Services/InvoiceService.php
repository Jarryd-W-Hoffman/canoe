<?php

namespace Payable\Contracts\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Payable\Contracts\Billable;
use Payable\Exceptions\BillingException;
use Payable\Portal\UpcomingInvoice;

/**
 * The billable's invoice history and the documents behind it.
 */
interface InvoiceService
{
    /**
     * A page of the billable's invoices, newest first, with the upcoming
     * invoice pinned above them.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function historyFor(Billable $billable, string $type, ?UpcomingInvoice $upcoming = null): LengthAwarePaginator;

    /**
     * The URL of the Paddle-hosted PDF for one of the billable's invoices.
     *
     * @throws BillingException When Paddle has not issued the PDF yet.
     */
    public function downloadUrlFor(Billable $billable, int|string $transactionId): string;
}
