<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Payable\Contracts\Services\SubscriptionService;
use Payable\Http\Requests\ChangePlanRequest;

class UpdateSubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * Move the billable's subscription onto the requested plan.
     */
    public function update(ChangePlanRequest $request): JsonResponse
    {
        $this->subscriptions->changePlan(
            $request->billable(),
            $request->offering(),
            $request->seats(),
        );

        return response()->json(['status' => 'ok']);
    }
}
