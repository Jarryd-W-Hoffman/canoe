<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Laravel\Paddle\Exceptions\PaddleException;
use Payable\Payable;
use Payable\RetrievesBillableModels;
use Payable\ValidPlan;

class UpdateSubscriptionController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Update the billable's subscription plan.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        $billable = $this->billable($request);

        $subscription = $billable->subscription();

        if (! $subscription || ! $subscription->valid()) {
            return response()->json(['message' => 'You are not subscribed.'], 422);
        }

        $interval = $request->input('interval', $this->intervalForKey($billable, $subscription));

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

        $priceId = $plan->priceForInterval($interval);

        $quantity = $request->filled('seats') ? max(1, (int) $request->input('seats')) : null;

        if ($subscription->hasPrice($priceId) && $quantity === null) {
            return response()->json(['message' => 'You are already subscribed to this plan.'], 422);
        }

        $subscription->setProrationBehavior(Payable::prorates());

        try {
            $subscription->swap($quantity !== null ? [$priceId => $quantity] : [$priceId]);
        } catch (PaddleException $e) {
            return response()->json(['message' => 'We are unable to update your plan right now.'], 422);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Determine the interval of the billable's current subscription.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Laravel\Paddle\Subscription  $subscription
     * @return string
     */
    protected function intervalForKey($billable, $subscription)
    {
        $priceId = optional($subscription->items->first())->price_id;

        $plan = Payable::billableForModel($billable)->plans()->findPlanByPrice($priceId);

        return $plan && $plan->yearlyId === $priceId ? 'yearly' : 'monthly';
    }
}