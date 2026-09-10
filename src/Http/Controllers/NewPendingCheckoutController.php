<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Payable\RetrievesBillableModels;

class NewPendingCheckoutController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Record the pending checkout ID for the billable.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $billable = $this->billable($request);

        $validator = Validator::make($request->all(), [
            'checkout_id' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        if (! $billable->customer) {
            return response()->json(['message' => 'You do not have a billing profile.'], 422);
        }

        $billable->customer->forceFill([
            'pending_checkout_id' => $request->input('checkout_id'),
        ])->save();

        return response()->json(['status' => 'ok']);
    }
}