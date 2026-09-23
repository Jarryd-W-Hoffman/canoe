<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Payable\Contracts\Services\CheckoutService;
use Payable\Http\Requests\PendingCheckoutRequest;

class NewPendingCheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkout,
    ) {}

    /**
     * Record the checkout the billable has just completed.
     */
    public function store(PendingCheckoutRequest $request): JsonResponse
    {
        $this->checkout->recordPending($request->billable(), $request->checkoutId());

        return response()->json(['status' => 'ok']);
    }
}
