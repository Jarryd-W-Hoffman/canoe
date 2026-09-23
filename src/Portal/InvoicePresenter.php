<?php

namespace Payable\Portal;

use Laravel\Paddle\Transaction;
use Payable\Contracts\Billable;

/**
 * Renders a transaction as a row in the portal's invoice table.
 */
class InvoicePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Transaction $transaction, Billable $billable, string $type): array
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
