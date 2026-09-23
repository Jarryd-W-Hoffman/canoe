<?php

namespace Payable\Services;

use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\CustomerRepository;
use Payable\Contracts\Services\CheckoutService as CheckoutServiceContract;
use Payable\Exceptions\BillingException;
use Payable\Plans\PlanOffering;

class CheckoutService implements CheckoutServiceContract
{
    public function __construct(
        protected CustomerRepository $customers,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function sessionFor(Billable $billable, PlanOffering $offering, int $seats = 1): array
    {
        $customer = $this->customers->ensureExistsFor($billable);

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

    /**
     * @throws BillingException
     */
    public function recordPending(Billable $billable, string $checkoutId): void
    {
        if (! $this->customers->exists($billable)) {
            throw BillingException::withoutBillingProfile();
        }

        $this->customers->setPendingCheckout($billable, $checkoutId);
    }

    public function clearPending(Billable $billable): void
    {
        $this->customers->setPendingCheckout($billable, null);
    }

    public function pendingFor(Billable $billable): ?string
    {
        return $this->customers->for($billable)?->pending_checkout_id;
    }
}
