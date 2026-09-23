<?php

namespace Payable\Paddle;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Laravel\Paddle\Payment;
use Laravel\Paddle\Subscription;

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
    public function previewPrices(Model $billable, array $priceIds, ?string $ip = null): Collection
    {
        if ($priceIds === []) {
            return collect();
        }

        return $this->remember(
            ['prices', $billable->paddleId(), $ip, ...$priceIds],
            fn () => $this->gateway->previewPrices($billable, $priceIds, $ip),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paymentMethodChanges(Subscription $subscription): array
    {
        return $this->gateway->paymentMethodChanges($subscription);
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
        $key = 'payable:'.sha1(implode('|', array_map(strval(...), $parts)));

        return $this->cache->remember($key, $this->seconds, $callback);
    }
}
