<?php

namespace Payable\Actions;

use Illuminate\Database\Eloquent\Model;
use Payable\Exceptions\BillingException;
use Payable\Exceptions\PaddleRequestFailed;

/**
 * Open a checkout that captures a new payment method for the subscription.
 *
 * A past due subscription may also update its method, in which case the
 * checkout collects the outstanding balance alongside it.
 */
class UpdatePaymentMethod
{
    /**
     * @return array<string, mixed>
     *
     * @throws BillingException
     */
    public function __invoke(Model $billable): array
    {
        $subscription = $billable->subscription();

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
}
