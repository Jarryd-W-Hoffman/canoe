<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Billables\BillableResolver;
use Payable\Contracts\Services\SubscriptionService;

class ResumeSubscriptionController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * Call off a cancelation that has not yet taken effect.
     */
    public function update(Request $request): JsonResponse
    {
        $this->subscriptions->resume($this->billables->resolve($request));

        return response()->json(['status' => 'ok']);
    }
}
