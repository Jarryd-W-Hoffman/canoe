<?php

namespace Canoe\Http\Controllers;

use Canoe\Contracts\Services\InvoiceService;
use Canoe\Exceptions\BillingException;
use Canoe\Http\Requests\BillableRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoices,
    ) {}

    /**
     * Send the customer to the Paddle-hosted PDF for one of their invoices.
     */
    public function download(
        BillableRequest $request,
        string $type,
        int|string $id,
        int|string $transaction,
    ): RedirectResponse {
        try {
            return redirect($this->invoices->downloadUrlFor($request->billable(), $transaction));
        } catch (BillingException $e) {
            // Handled here rather than by the exception handler, so it has to
            // be reported here too: a Paddle failure is still worth knowing about.
            report($e);

            return redirect()
                ->route('canoe.portal', ['type' => $type, 'id' => $id])
                ->with('canoe_error', $e->getMessage());
        }
    }
}
