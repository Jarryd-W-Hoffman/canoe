<?php

namespace BillKit\Http\Controllers;

use BillKit\Contracts\Services\BillableResolver;
use BillKit\Contracts\Services\InvoiceService;
use BillKit\Exceptions\BillingException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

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
                ->route('billkit.portal', ['type' => $type, 'id' => $id])
                ->with('billkit_error', $e->getMessage());
        }
    }
}
