<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\RetrievesBillableModels;

class PortalStatusController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Get the current subscription status of the billable.
     *
     * @return JsonResponse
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
