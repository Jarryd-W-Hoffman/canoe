<?php

namespace Payable\Paddle;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Collection;
use Laravel\Paddle\Payment;
use Laravel\Paddle\Subscription;
use Payable\Contracts\Billable;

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
     * @return Collection<int, object>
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
     * @return array<string, mixed>|null
     */
    public function nextTransaction(Subscription $subscription): ?array
    {
        return $this->remember(
            ['next-transaction', $subscription->paddle_id],
            fn () => $this->gateway->nextTransaction($subscription),
        );
    }

    public function nextPayment(Subscription $subscription): ?Payment
    {
        return $this->remember(
            ['next-payment', $subscription->paddle_id],
            fn () => $this->gateway->nextPayment($subscription),
        );
    }

    /**
     * Cache the callback's result under a key built from the given parts.
     *
     * @param  array<int, string|null>  $parts
     */
    protected function remember(array $parts, callable $callback): mixed
    {
        return $this->cache->remember($this->key($parts), $this->seconds, $callback);
    }

    /**
     * The cache key for the given parts.
     *
     * @param  array<int, string|null>  $parts
     */
    protected function key(array $parts): string
    {
        return 'payable:'.sha1(implode('|', array_map(strval(...), $parts)));
    }
}
