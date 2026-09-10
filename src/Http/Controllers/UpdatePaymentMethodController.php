<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Paddle\Exceptions\PaddleException;
use Payable\RetrievesBillableModels;

class UpdatePaymentMethodController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Create a checkout session to update the billable's payment method.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        $billable = $this->billable($request);

        $subscription = $billable->subscription();

        if (! $subscription || (! $subscription->valid() && ! $subscription->pastDue())) {
            return response()->json(['message' => 'Payment methods can only be updated for active subscriptions.'], 422);
        }

        try {
            $transaction = $subscription->paymentMethodUpdateTransaction();

            return response()->json([
                'checkout' => (object) [
                    'settings' => (object) [
                        'displayMode' => 'overlay',
                        'frameInitialHeight' => '450',
                    ],
                    'transactionId' => $transaction['id'],
                ],
            ]);
        } catch (PaddleException $e) {
            return response()->json(['message' => 'We are unable to update your payment method right now.'], 422);
        }
    }
}