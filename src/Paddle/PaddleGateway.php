<?php

namespace BillKit\Paddle;

use BillKit\Contracts\Billable;
use Illuminate\Support\Collection;
use Laravel\Paddle\Payment;
use Laravel\Paddle\PricePreview;
use Laravel\Paddle\Subscription;

/**
 * The Paddle API calls the billing portal needs beyond what Cashier keeps
 * in the local database.
 *
 * Every one of these is a synchronous HTTP call made while rendering the
 * portal, so an implementation is expected to degrade rather than throw:
 * a portal that loses its next payment date is better than one that 500s.
 */
interface PaddleGateway
{
    /**
     * Preview what the given prices cost the billable in their locale.
     *
     * @param  array<int, string>  $priceIds
     * @return Collection<int, PricePreview>
     */
    public function previewPrices(Billable $billable, array $priceIds, ?string $ip = null): Collection;

    /**
     * The subscription's completed transactions, most recent first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function completedTransactions(Subscription $subscription): array;

    /**
     * The payment methods saved against the Paddle customer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function savedPaymentMethods(string $customerId): array;

    /**
     * The subscription's next transaction, as Paddle projects it.
     *
     * @return array<string, mixed>|null
     */
    public function nextTransaction(Subscription $subscription): ?array;

    /**
     * The subscription's next scheduled payment.
     */
    public function nextPayment(Subscription $subscription): ?Payment;
}
