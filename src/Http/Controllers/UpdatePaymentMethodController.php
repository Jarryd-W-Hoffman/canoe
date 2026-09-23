<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Billables\BillableResolver;
use Payable\Contracts\Services\PaymentMethodService;

class UpdatePaymentMethodController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected PaymentMethodService $paymentMethods,
    ) {}

    /**
     * Open a checkout that captures a new payment method.
     */
    public function update(Request $request): JsonResponse
    {
        return response()->json(
            $this->paymentMethods->startUpdate($this->billables->resolve($request))
        );
    }
}
