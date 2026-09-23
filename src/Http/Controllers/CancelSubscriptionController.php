<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Actions\CancelSubscription;
use Payable\Billables\BillableResolver;

class CancelSubscriptionController extends Controller
{
    /**
     * Cancel the billable's subscription at the end of the billing period.
     */
    public function update(Request $request, BillableResolver $billables, CancelSubscription $cancel): JsonResponse
    {
        $cancel($billables->resolve($request));

        return response()->json(['status' => 'ok']);
    }
}
