<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Contracts\Services\BillableResolver;
use Payable\Contracts\Services\SubscriptionService;
use Payable\Http\Requests\CancelSubscriptionRequest;
use Payable\Http\Requests\ChangePlanRequest;
use Payable\Http\Requests\SubscribeRequest;

class SubscriptionController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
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

    /**
     * Cancel the subscription, when the billing period ends or on the spot.
     */
    public function cancel(CancelSubscriptionRequest $request): JsonResponse
    {
        $this->subscriptions->cancel($request->billable(), $request->timing());

        return response()->json(['status' => 'ok']);
    }

    /**
     * Call off a cancelation that has not yet taken effect.
     */
    public function resume(Request $request): JsonResponse
    {
        $this->subscriptions->resume($this->billables->resolve($request));

        return response()->json(['status' => 'ok']);
    }
}
