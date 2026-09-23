<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Payable\Actions\RecordPendingCheckout;
use Payable\Http\Requests\PendingCheckoutRequest;

class NewPendingCheckoutController extends Controller
{
    /**
     * Record the checkout the billable has just completed.
     */
    public function store(PendingCheckoutRequest $request, RecordPendingCheckout $record): JsonResponse
    {
        $record($request->billable(), $request->checkoutId());

        return response()->json(['status' => 'ok']);
    }
}
