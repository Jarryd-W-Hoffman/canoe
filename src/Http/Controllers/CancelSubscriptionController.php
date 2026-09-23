<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Billables\BillableResolver;
use Payable\Contracts\Services\SubscriptionService;

class CancelSubscriptionController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * Cancel the billable's subscription at the end of the billing period.
     */
    public function update(Request $request): JsonResponse
    {
        $this->subscriptions->cancel($this->billables->resolve($request));

        return response()->json(['status' => 'ok']);
    }
}
