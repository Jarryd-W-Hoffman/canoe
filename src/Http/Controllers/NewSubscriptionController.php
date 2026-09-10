<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Laravel\Paddle\Exceptions\PaddleException;
use Payable\Contracts\Actions\GeneratesCheckoutSessions;
use Payable\Payable;
use Payable\RetrievesBillableModels;
use Payable\ValidPlan;

class NewSubscriptionController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Create a new subscription checkout session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $billable = $this->billable($request);

        if ($billable->subscribed()) {
            return response()->json(['message' => 'You are already subscribed.'], 422);
        }

        $interval = $request->input('interval', 'monthly');

        $planRule = new ValidPlan($billable, $interval);

        $validator = Validator::make($request->all(), [
            'plan' => ['required', 'string', $planRule],
            'interval' => ['required', 'in:monthly,yearly'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $plan = $planRule->plan();

        Payable::billableForModel($billable)->validatePlanEligibility($billable, $plan);

        try {
            return response()->json(
                app(GeneratesCheckoutSessions::class)->create($billable, $plan, $request)
            );
        } catch (PaddleException $e) {
            return response()->json(['message' => 'Unable to start the checkout session.'], 422);
        }
    }
}