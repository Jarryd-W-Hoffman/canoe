<?php

namespace Payable\Actions;

use Laravel\Paddle\Subscription;
use Payable\Contracts\Actions\GeneratesCheckoutSessions;
use Payable\Contracts\Billable;
use Payable\Plans\PlanOffering;

class GenerateCheckoutSession implements GeneratesCheckoutSessions
{
    /**
     * Create a Paddle.js checkout configuration for the given offering.
     *
     * @return array<string, mixed>
     */
    public function create(Billable $billable, PlanOffering $offering, int $seats = 1): array
    {
        $customer = $billable->customer ?? $billable->createAsCustomer();

        return [
            'checkout' => (object) [
                'settings' => (object) [
                    'displayMode' => 'overlay',
                    'frameTarget' => 'checkout-container',
                    'frameInitialHeight' => '450',
                    'frameStyle' => 'width: 100%; min-width: 312px; background-color: transparent; border: none;',
                    'locale' => 'en',
                    'allowLogout' => false,
                ],
                'customer' => (object) [
                    'id' => $customer->paddle_id,
                ],
                'items' => [
                    (object) [
                        'priceId' => $offering->priceId,
                        'quantity' => max(1, $seats),
                    ],
                ],
                'customData' => (object) [
                    'subscription_type' => Subscription::DEFAULT_TYPE,
                ],
            ],
        ];
    }
}
