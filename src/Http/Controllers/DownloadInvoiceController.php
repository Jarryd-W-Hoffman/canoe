<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use LogicException;
use Payable\RetrievesBillableModels;

class DownloadInvoiceController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Redirect the user to download the given invoice PDF.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string|null  $type
     * @param  int|string|null  $id
     * @param  int  $transaction
     * @return \Illuminate\Http\RedirectResponse
     */
    public function show(Request $request, $type = null, $id = null, $transaction = null)
    {
        $billable = $this->billable($request, $type, $id);

        $transaction = $billable->transactions()->findOrFail($transaction);

        try {
            return $transaction->redirectToInvoicePdf();
        } catch (LogicException $e) {
            return redirect()->route('payable.portal', ['type' => $type, 'id' => $id])
                ->with('payable_error', 'Your invoice is not available for download yet. Please try again shortly.');
        }
    }
}