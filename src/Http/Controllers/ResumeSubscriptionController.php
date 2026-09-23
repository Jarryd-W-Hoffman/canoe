<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Actions\ResumeSubscription;
use Payable\Billables\BillableResolver;

class ResumeSubscriptionController extends Controller
{
    /**
     * Call off a cancelation that has not yet taken effect.
     */
    public function update(Request $request, BillableResolver $billables, ResumeSubscription $resume): JsonResponse
    {
        $resume($billables->resolve($request));

        return response()->json(['status' => 'ok']);
    }
}
