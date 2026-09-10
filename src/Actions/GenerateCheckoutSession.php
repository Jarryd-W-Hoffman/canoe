<?php

namespace Payable\Actions;

use Laravel\Paddle\Subscription;
use Payable\Contracts\Actions\GeneratesCheckoutSessions;
use Payable\Plan;

class GenerateCheckoutSession implements GeneratesCheckoutSessions
{
    /**
     * Create a checkout session for the given billable and plan.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Payable\Plan  $plan
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function create($billable, Plan $plan, $request)
    {
        $interval = $request->input('interval', 'monthly');

        $priceId = $plan->priceForInterval($interval);

        $seats = max(1, (int) $request->input('seats', 1));

        $customer = $billable->customer ?? $billable->createAsCustomer();

        return [
            'checkout' => (object) [
                'settings' => (object) [
                    // 'displayMode' => 'inline',
                    // 'frameInitialHeight' => '450',
                    // 'frameStyle' => 'width:100%;min-width:312px;',
                    // 'locale' => 'en',
                    'displayMode' => "overlay",
                    'frameTarget' => "checkout-container",
                    'frameInitialHeight' => "450",
                    'frameStyle' => "width: 100%; min-width: 312px; background-color: transparent; border: none;",
                    'locale' => "en",
                    'allowLogout' => false
                ],
                'customer' => (object) [
                    'id' => $customer->paddle_id,
                ],
                'items' => [
                    (object) [
                        'priceId' => $priceId,
                        'quantity' => $seats,
                    ],
                ],
                'customData' => (object) [
                    'subscription_type' => Subscription::DEFAULT_TYPE,
                ],
            ],
        ];
    }
}