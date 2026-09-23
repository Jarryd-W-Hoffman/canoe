<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Billables\BillableResolver;

class PortalStatusController extends Controller
{
    /**
     * Report whether the billable's checkout has been confirmed yet.
     */
    public function show(Request $request, BillableResolver $billables): JsonResponse
    {
        $billable = $billables->resolve($request);

        return response()->json([
            'pending' => (bool) $billable->pendingCheckoutId(),
            'subscribed' => (bool) $billable->subscribed(),
        ]);
    }
}
