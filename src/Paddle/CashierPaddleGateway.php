<?php

namespace BillKit\Paddle;

use BillKit\Contracts\Billable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Paddle\Cashier;
use Laravel\Paddle\Customer;
use Laravel\Paddle\Payment;
use Laravel\Paddle\PricePreview;
use Laravel\Paddle\Subscription;
use Laravel\Paddle\Transaction;
use Throwable;

/**
 * Talks to Paddle through Cashier.
 *
 * Each read guards against stale or invalid references: these run while
 * the portal is being rendered, and a subscription Paddle no longer knows
 * about should cost the customer one panel, not the whole page. The writes
 * let their failures through, for the caller to report to the customer.
 */
class CashierPaddleGateway implements PaddleGateway
{
    /**
     * @param  array<int, string>  $priceIds
     * @return Collection<int, PricePreview>
     */
    public function previewPrices(Billable $billable, array $priceIds, ?string $ip = null): Collection
    {
        if ($priceIds === []) {
            return collect();
        }

        return $this->attempt(
            fn () => $billable->previewPrices($priceIds, array_filter(['customer_ip_address' => $ip])),
        ) ?? collect();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function completedTransactions(Subscription $subscription): array
    {
        if (! $subscription->paddle_id) {
            return [];
        }

        /** @var array<int, array<string, mixed>> $transactions */
        $transactions = $this->attempt(fn () => Cashier::api('GET', 'transactions', [
            'subscription_id' => $subscription->paddle_id,
            'status' => 'completed',
        ])['data'] ?? []) ?? [];

        return collect($transactions)->sortByDesc('created_at')->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function savedPaymentMethods(string $customerId): array
    {
        return $this->attempt(
            fn () => Cashier::api('GET', "customers/{$customerId}/payment-methods")['data'] ?? [],
        ) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function price(string $priceId): array
    {
        return Cashier::api('GET', 'prices/'.rawurlencode($priceId))['data'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function creditBalances(string $customerId): array
    {
        return $this->attempt(
            fn () => Cashier::api('GET', "customers/{$customerId}/credit-balances")['data'] ?? [],
        ) ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextTransaction(Subscription $subscription): ?array
    {
        if (! $subscription->paddle_id) {
            return null;
        }

        return $this->attempt(fn () => Arr::get(
            $subscription->asPaddleSubscription('next_transaction'), 'next_transaction'
        ));
    }

    public function nextPayment(Subscription $subscription): ?Payment
    {
        return $this->attempt(fn () => $subscription->nextPayment());
    }

    public function createCustomer(Billable $billable): Customer
    {
        return $billable->createAsCustomer();
    }

    public function swap(Subscription $subscription, array $items, string $prorationBehavior): void
    {
        $subscription->setProrationBehavior($prorationBehavior)->swap($items);
    }

    public function cancel(Subscription $subscription, bool $immediately = false): void
    {
        $subscription->cancel($immediately);
    }

    public function stopCancelation(Subscription $subscription): void
    {
        $subscription->stopCancelation();
    }

    public function pause(Subscription $subscription, bool $immediately = false): void
    {
        $subscription->pause($immediately);
    }

    public function resume(Subscription $subscription): void
    {
        $subscription->resume();
    }

    /**
     * @return array<string, mixed>
     */
    public function paymentMethodUpdateTransaction(Subscription $subscription): array
    {
        return $subscription->paymentMethodUpdateTransaction();
    }

    public function invoicePdf(Transaction $transaction): ?string
    {
        return $transaction->invoicePdf();
    }

    /**
     * Run a Paddle call, reporting and swallowing any failure.
     */
    protected function attempt(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
