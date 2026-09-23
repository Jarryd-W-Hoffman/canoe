<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Payable\Actions\SubscribeToPlan;
use Payable\Http\Requests\SubscribeRequest;

class NewSubscriptionController extends Controller
{
    /**
     * Open a checkout for the billable's first subscription.
     */
    public function store(SubscribeRequest $request, SubscribeToPlan $subscribe): JsonResponse
    {
        return response()->json($subscribe(
            $request->billable(),
            $request->offering(),
            $request->seats() ?? 1,
        ));
    }
}
