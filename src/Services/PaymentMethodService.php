<?php

namespace Payable\Services;

use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\SubscriptionRepository;
use Payable\Contracts\Services\PaymentMethodService as PaymentMethodServiceContract;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;
use Payable\Paddle\PaddleGateway;
use Payable\Portal\PaymentMethod;

class PaymentMethodService implements PaymentMethodServiceContract
{
    public function __construct(
        protected PaddleGateway $paddle,
        protected SubscriptionRepository $subscriptions,
    ) {}

    /**
     * The payment method the billable's subscription will be billed on.
     *
     * Paddle does not surface a method captured by a payment method update
     * against the customer's saved methods, so the subscription's most
     * recent completed payment method change is the authoritative answer.
     * Only a subscription that has never changed its method falls back to
     * the saved list.
     */
    public function currentFor(Billable $billable): PaymentMethod
    {
        $customerId = $billable->paddleId();

        if (! $customerId) {
            return PaymentMethod::none();
        }

        $subscription = $this->subscriptions->for($billable);

        return PaymentMethod::fromPaddle(
            $this->fromLatestChange($subscription) ?? $this->fromSavedMethods($customerId)
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BillingException
     */
    public function startUpdate(Billable $billable): array
    {
        $subscription = $this->subscriptions->for($billable);

        if (! $subscription || ! ($subscription->valid() || $subscription->pastDue())) {
            throw BillingException::paymentMethodRequiresSubscription();
        }

        $transaction = PaddleRequestFailed::translating(
            'We are unable to update your payment method right now.',
            fn () => $subscription->paymentMethodUpdateTransaction(),
        );

        return [
            'checkout' => (object) [
                'settings' => (object) [
                    'displayMode' => 'overlay',
                    'frameInitialHeight' => '450',
                ],
                'transactionId' => $transaction['id'],
            ],
        ];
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
