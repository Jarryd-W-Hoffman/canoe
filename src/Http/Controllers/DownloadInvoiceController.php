<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use LogicException;
use Payable\Billables\BillableResolver;
use Payable\Contracts\Repositories\TransactionRepository;

class DownloadInvoiceController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected TransactionRepository $transactions,
    ) {}

    /**
     * Redirect the customer to the Paddle-hosted invoice PDF.
     */
    public function show(
        Request $request,
        ?string $type = null,
        int|string|null $id = null,
        int|string|null $transaction = null,
    ): RedirectResponse {
        $billable = $this->billables->resolve($request, $type, $id);

        $invoice = $this->transactions->findOrFail($billable, $transaction);

        try {
            return $invoice->redirectToInvoicePdf();
        } catch (LogicException $e) {
            return redirect()
                ->route('payable.portal', ['type' => $type, 'id' => $id])
                ->with('payable_error', 'Your invoice is not available for download yet. Please try again shortly.');
        }
    }
}
