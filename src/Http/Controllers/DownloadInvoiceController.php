<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use LogicException;
use Payable\Billables\BillableResolver;

class DownloadInvoiceController extends Controller
{
    /**
     * Redirect the customer to the Paddle-hosted invoice PDF.
     */
    public function show(
        Request $request,
        BillableResolver $billables,
        ?string $type = null,
        int|string|null $id = null,
        int|string|null $transaction = null,
    ): RedirectResponse {
        $billable = $billables->resolve($request, $type, $id);

        $transaction = $billable->transactions()->findOrFail($transaction);

        try {
            return $transaction->redirectToInvoicePdf();
        } catch (LogicException $e) {
            return redirect()
                ->route('payable.portal', ['type' => $type, 'id' => $id])
                ->with('payable_error', 'Your invoice is not available for download yet. Please try again shortly.');
        }
    }
}
