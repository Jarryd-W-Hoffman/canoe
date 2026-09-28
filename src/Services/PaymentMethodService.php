<?php

namespace BillKit\Services;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\SubscriptionRepository;
use BillKit\Contracts\Services\PaymentMethodService as PaymentMethodServiceContract;
use BillKit\Exceptions\BillingException;
use BillKit\Exceptions\PaddleRequestFailed;
use BillKit\Paddle\PaddleGateway;
use BillKit\Portal\PaymentMethod;
use Laravel\Paddle\Subscription;

class PaymentMethodService implements PaymentMethodServiceContract
{
    public function __construct(
        protected PaddleGateway $paddle,
        protected SubscriptionRepository $subscriptions,
    ) {}

    /**
     * The payment method the billable's subscription will be billed on.
     *
     * The authoritative answer is the most recent completed transaction
     * that actually took a payment: the original checkout for a new
     * subscription, a renewal after that, or a payment method change once
     * the customer makes one. Paddle surfaces none of those through the
     * customer's saved methods — that list is empty for a customer who has
     * only ever subscribed — so it is a last resort rather than the source.
     */
    public function currentFor(Billable $billable): PaymentMethod
    {
        $customerId = $billable->paddleId();

        if (! $customerId) {
            return PaymentMethod::none();
        }

        $subscription = $this->subscriptions->for($billable);

        return PaymentMethod::fromPaddle(
            $this->fromLatestTransaction($subscription) ?? $this->fromSavedMethods($customerId)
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
            fn () => $this->paddle->paymentMethodUpdateTransaction($subscription),
        );

        return [
            'checkout' => (object) [
                'settings' => (object) array_filter([
                    'displayMode' => 'overlay',
                    'frameInitialHeight' => '450',
                    'locale' => BillKit::checkoutLocale(),
                ], fn ($value) => $value !== null),
                'transactionId' => $transaction['id'],
            ],
        ];
    }

    /**
     * The method behind the subscription's most recent payment.
     *
     * Transactions arrive newest first. A transaction can complete without
     * taking a payment — a fully discounted renewal, or a method change
     * still awaiting authorization — so the first one carrying payment
     * details is the answer rather than simply the first one.
     *
     * @return array<string, mixed>|null
     */
    protected function fromLatestTransaction(?Subscription $subscription): ?array
    {
        if (! $subscription) {
            return null;
        }

        foreach ($this->paddle->completedTransactions($subscription) as $transaction) {
            // Paddle lists a transaction's payment attempts newest first. An
            // earlier attempt may have been a card that was declined before
            // the customer tried another, so the attempt that was captured
            // is the one that paid, and failing that the most recent one.
            /** @var array<int, array<string, mixed>> $payments */
            $payments = $transaction['payments'] ?? [];

            $attempts = collect($payments)
                ->filter(fn (array $payment) => ! empty($payment['method_details']));

            $payment = $attempts->firstWhere('status', 'captured') ?? $attempts->first();

            if ($payment) {
                return $payment['method_details'];
            }
        }

        return null;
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
