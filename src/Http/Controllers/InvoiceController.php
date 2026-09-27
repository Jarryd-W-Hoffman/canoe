<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Contracts\Services\BillableResolver;
use Payable\Contracts\Services\InvoiceService;
use Payable\Exceptions\BillingException;

class InvoiceController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected InvoiceService $invoices,
    ) {}

    /**
     * Send the customer to the Paddle-hosted PDF for one of their invoices.
     */
    public function download(
        Request $request,
        ?string $type = null,
        int|string|null $id = null,
        int|string|null $transaction = null,
    ): RedirectResponse {
        $billable = $this->billables->resolve($request, $type, $id);

        try {
            return redirect($this->invoices->downloadUrlFor($billable, $transaction));
        } catch (BillingException $e) {
            // Handled here rather than by the exception handler, so it has to
            // be reported here too: a Paddle failure is still worth knowing about.
            report($e);

            return redirect()
                ->route('payable.portal', ['type' => $type, 'id' => $id])
                ->with('payable_error', $e->getMessage());
        }
    }
}
