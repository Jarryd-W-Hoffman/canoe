<?php

namespace Payable\Portal;

use Illuminate\Database\Eloquent\Model;
use Laravel\Paddle\Subscription;
use Payable\Paddle\PaddleGateway;

/**
 * Finds the payment method a subscription will actually be billed on.
 *
 * Paddle does not surface a method captured by a payment method update
 * against the customer's saved methods, so the subscription's most recent
 * completed payment method change is the authoritative answer. Only a
 * subscription that has never changed its method falls back to the saved
 * list.
 */
class PaymentMethodLocator
{
    public function __construct(
        protected PaddleGateway $paddle,
    ) {}

    public function for(Model $billable, ?Subscription $subscription): PaymentMethod
    {
        $customerId = $billable->paddleId();

        if (! $customerId) {
            return PaymentMethod::none();
        }

        return PaymentMethod::fromPaddle(
            $this->fromLatestChange($subscription) ?? $this->fromSavedMethods($customerId)
        );
    }

    /**
     * The method captured by the subscription's last payment method change.
     *
     * @return array<string, mixed>|null
     */
    protected function fromLatestChange(?Subscription $subscription): ?array
    {
        if (! $subscription) {
            return null;
        }

        $latest = $this->paddle->paymentMethodChanges($subscription)[0] ?? null;

        $payments = $latest['payments'] ?? [];

        return $payments === [] ? null : collect($payments)->last()['method_details'] ?? null;
    }

    /**
     * The first method saved against the Paddle customer.
     *
     * @return array<string, mixed>|null
     */
    protected function fromSavedMethods(string $customerId): ?array
    {
        return $this->paddle->savedPaymentMethods($customerId)[0] ?? null;
    }
}
