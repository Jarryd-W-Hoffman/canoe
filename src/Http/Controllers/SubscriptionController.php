<?php

namespace BillKit\Http\Controllers;

use BillKit\Contracts\Services\SubscriptionService;
use BillKit\Http\Requests\BillableRequest;
use BillKit\Http\Requests\CancelSubscriptionRequest;
use BillKit\Http\Requests\ChangePlanRequest;
use BillKit\Http\Requests\SubscribeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class SubscriptionController extends Controller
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
     * Pause the subscription, as the configured pause policy says.
     */
    public function pause(BillableRequest $request): JsonResponse
    {
        $this->subscriptions->pause($request->billable());

        return response()->json(['status' => 'ok']);
    }

    /**
     * Call off a cancellation or pause that has not yet taken effect, or
     * start a paused subscription again.
     */
    public function resume(BillableRequest $request): JsonResponse
    {
        $this->subscriptions->resume($request->billable());

        return response()->json(['status' => 'ok']);
    }
}
