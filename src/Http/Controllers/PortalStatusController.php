<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\RetrievesBillableModels;

class PortalStatusController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Get the current subscription status of the billable.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request)
    {
        $billable = $this->billable($request);

        return response()->json([
            'pending' => (bool) $billable->pendingCheckoutId(),
            'subscribed' => (bool) $billable->subscribed(),
        ]);
    }
}