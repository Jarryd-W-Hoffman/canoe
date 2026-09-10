<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Paddle\Exceptions\PaddleException;
use Payable\RetrievesBillableModels;

class CancelSubscriptionController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Cancel the billable's subscription at the end of the billing period.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        $billable = $this->billable($request);

        $subscription = $billable->subscription();

        if (! $subscription || $subscription->canceled() || $subscription->onGracePeriod()) {
            return response()->json(['message' => 'You do not have an active subscription to cancel.'], 422);
        }

        if ($subscription->paused()) {
            return response()->json(['message' => 'A paused subscription cannot be canceled.'], 422);
        }

        try {
            $subscription->cancel();
        } catch (PaddleException $e) {
            return response()->json(['message' => 'We are unable to cancel your subscription right now.'], 422);
        }

        return response()->json(['status' => 'ok']);
    }
}