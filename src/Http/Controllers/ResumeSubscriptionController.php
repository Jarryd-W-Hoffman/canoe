<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Paddle\Exceptions\PaddleException;
use Payable\RetrievesBillableModels;

class ResumeSubscriptionController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Resume the billable's canceled subscription.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        $billable = $this->billable($request);

        $subscription = $billable->subscription();

        if (! $subscription || ! $subscription->onGracePeriod()) {
            return response()->json(['message' => 'Your subscription is not scheduled to be canceled.'], 422);
        }

        try {
            $subscription->stopCancelation();
        } catch (PaddleException $e) {
            return response()->json(['message' => 'We are unable to resume your subscription right now.'], 422);
        }

        return response()->json(['status' => 'ok']);
    }
}