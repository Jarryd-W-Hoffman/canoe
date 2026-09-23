<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Actions\UpdatePaymentMethod;
use Payable\Billables\BillableResolver;

class UpdatePaymentMethodController extends Controller
{
    /**
     * Open a checkout that captures a new payment method.
     */
    public function update(Request $request, BillableResolver $billables, UpdatePaymentMethod $update): JsonResponse
    {
        return response()->json($update($billables->resolve($request)));
    }
}
