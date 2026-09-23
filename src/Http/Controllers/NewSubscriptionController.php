<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Payable\Contracts\Services\SubscriptionService;
use Payable\Http\Requests\SubscribeRequest;

class NewSubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * Open a checkout for the billable's first subscription.
     */
    public function store(SubscribeRequest $request): JsonResponse
    {
        return response()->json($this->subscriptions->subscribe(
            $request->billable(),
            $request->offering(),
            $request->seats() ?? 1,
        ));
    }
}
