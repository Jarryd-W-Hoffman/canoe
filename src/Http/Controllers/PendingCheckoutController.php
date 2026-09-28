<?php

namespace BillKit\Http\Controllers;

use BillKit\Contracts\Services\CheckoutService;
use BillKit\Http\Requests\PendingCheckoutRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class PendingCheckoutController extends Controller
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
