<?php

namespace BillKit\Paddle;

use BillKit\Contracts\Billable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Paddle\Cashier;
use Laravel\Paddle\Payment;
use Laravel\Paddle\PricePreview;
use Laravel\Paddle\Subscription;
use Throwable;

/**
 * Talks to Paddle through Cashier.
 *
 * Each call guards against stale or invalid references: these run while
 * the portal is being rendered, and a subscription Paddle no longer knows
 * about should cost the customer one panel, not the whole page.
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
