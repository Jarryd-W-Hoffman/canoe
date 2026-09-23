<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Payable\Actions\ChangePlan;
use Payable\Http\Requests\ChangePlanRequest;

class UpdateSubscriptionController extends Controller
{
    /**
     * Move the billable's subscription onto the requested plan.
     */
    public function update(ChangePlanRequest $request, ChangePlan $changePlan): JsonResponse
    {
        $changePlan($request->billable(), $request->offering(), $request->seats());

        return response()->json(['status' => 'ok']);
    }
}
