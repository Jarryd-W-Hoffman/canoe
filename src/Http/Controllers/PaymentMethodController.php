<?php

namespace BillKit\Http\Controllers;

use BillKit\Contracts\Services\PaymentMethodService;
use BillKit\Http\Requests\BillableRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class PaymentMethodController extends Controller
{
    public function __construct(
        protected PaymentMethodService $paymentMethods,
    ) {}

    /**
     * Open a checkout that captures a new payment method.
     */
    public function update(BillableRequest $request): JsonResponse
    {
        return response()->json(
            $this->paymentMethods->startUpdate($request->billable())
        );
    }
}
