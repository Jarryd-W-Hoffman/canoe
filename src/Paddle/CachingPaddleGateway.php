<?php

namespace BillKit\Paddle;

use BillKit\Contracts\Billable;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Collection;
use Laravel\Paddle\Customer;
use Laravel\Paddle\Payment;
use Laravel\Paddle\PricePreview;
use Laravel\Paddle\Subscription;
use Laravel\Paddle\SubscriptionItem;
use Laravel\Paddle\Transaction;

/**
 * Remembers Paddle's answers for a short while.
 *
 * Rendering the portal costs several round trips to Paddle, which is a
 * lot to pay on every refresh of a page whose answers barely move. Only
 * the reads that survive being a little stale are cached: a customer who
 * has just changed their payment method must see the new one at once, so
 * payment methods are always fetched fresh.
 */
class CachingPaddleGateway implements PaddleGateway
{
    public function __construct(
        protected PaddleGateway $gateway,
        protected Repository $cache,
        protected int $seconds,
    ) {}

    /**
     * @param  array<int, string>  $priceIds
     * @return Collection<int, PricePreview>
     */
    public function previewPrices(Billable $billable, array $priceIds, ?string $ip = null): Collection
    {
        if ($priceIds === []) {
            return collect();
        }

        $key = $this->key(['prices', $billable->paddleId(), $ip, ...$priceIds]);

        if (($cached = $this->cache->get($key)) !== null) {
            return $cached;
        }

        $prices = $this->gateway->previewPrices($billable, $priceIds, $ip);

        // Paddle prices every price it is asked about, so nothing back means
        // the call failed. Remembering that would strip the prices from every
        // plan card until the cache expired.
        if ($prices->isNotEmpty()) {
            $this->cache->put($key, $prices, $this->seconds);
        }

        return $prices;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function completedTransactions(Subscription $subscription): array
    {
        return $this->gateway->completedTransactions($subscription);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function savedPaymentMethods(string $customerId): array
    {
        return $this->gateway->savedPaymentMethods($customerId);
    }

    /**
     * Never cached: a check of the configuration must see Paddle as it is.
     *
     * @return array<string, mixed>
     */
    public function price(string $priceId): array
    {
        return $this->gateway->price($priceId);
    }

    /**
     * Never cached: it is money the customer is about to act on, and it
     * changes whenever a renewal spends it or a downgrade adds to it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function creditBalances(string $customerId): array
    {
        return $this->gateway->creditBalances($customerId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextTransaction(Subscription $subscription): ?array
    {
        return $this->remember(
            ['next-transaction', ...$this->state($subscription)],
            fn () => $this->gateway->nextTransaction($subscription),
        );
    }

    public function nextPayment(Subscription $subscription): ?Payment
    {
        return $this->remember(
            ['next-payment', ...$this->state($subscription)],
            fn () => $this->gateway->nextPayment($subscription),
        );
    }

    /**
     * Cache the callback's result under a key built from the given parts.
     *
     * @template TValue
     *
     * @param  array<int, string|null>  $parts
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    protected function remember(array $parts, Closure $callback): mixed
    {
        return $this->cache->remember($this->key($parts), $this->seconds, $callback);
    }

    // Writes go straight through. What they change is part of the state the
    // cached reads are keyed on, so a successful write retires those reads.

    public function createCustomer(Billable $billable): Customer
    {
        return $this->gateway->createCustomer($billable);
    }

    public function swap(Subscription $subscription, array $items, string $prorationBehavior): void
    {
        $this->gateway->swap($subscription, $items, $prorationBehavior);
    }

    public function cancel(Subscription $subscription, bool $immediately = false): void
    {
        $this->gateway->cancel($subscription, $immediately);
    }

    public function stopCancelation(Subscription $subscription): void
    {
        $this->gateway->stopCancelation($subscription);
    }

    public function pause(Subscription $subscription, bool $immediately = false): void
    {
        $this->gateway->pause($subscription, $immediately);
    }

    public function resume(Subscription $subscription): void
    {
        $this->gateway->resume($subscription);
    }

    /**
     * @return array<string, mixed>
     */
    public function paymentMethodUpdateTransaction(Subscription $subscription): array
    {
        return $this->gateway->paymentMethodUpdateTransaction($subscription);
    }

    public function invoicePdf(Transaction $transaction): ?string
    {
        return $this->gateway->invoicePdf($transaction);
    }

    /**
     * What a subscription's upcoming charges depend on, as key parts.
     *
     * Changing plan or seats, canceling, resuming and pausing each change
     * one of these locally the moment they succeed, and Cashier's webhooks
     * change them for anything done at Paddle. Keying on them retires a
     * cached answer as soon as it could have become wrong, instead of
     * leaving the customer to see the old charges until it expires.
     *
     * @return array<int, string|null>
     */
    protected function state(Subscription $subscription): array
    {
        /** @var Collection<int, SubscriptionItem> $items */
        $items = $subscription->items;

        return [
            $subscription->paddle_id,
            $subscription->status,
            $subscription->ends_at?->toIso8601String(),
            $subscription->paused_at?->toIso8601String(),
            $subscription->trial_ends_at?->toIso8601String(),
            $items
                ->map(fn (SubscriptionItem $item) => $item->price_id.'x'.$item->quantity)
                ->sort()
                ->implode(','),
        ];
    }

    /**
     * The cache key for the given parts.
     *
     * @param  array<int, string|null>  $parts
     */
    protected function key(array $parts): string
    {
        return 'billkit:'.sha1(implode('|', array_map(strval(...), $parts)));
    }
}
