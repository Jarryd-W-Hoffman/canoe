<?php

namespace BillKit\Paddle;

use BillKit\Contracts\Billable;
use Illuminate\Support\Collection;
use Laravel\Paddle\Customer;
use Laravel\Paddle\Payment;
use Laravel\Paddle\PricePreview;
use Laravel\Paddle\Subscription;
use Laravel\Paddle\Transaction;

/**
 * Every call BillKit makes to Paddle.
 *
 * Services reach Paddle only through here, so what talks to Paddle is in
 * one place and can be swapped or faked as a whole.
 *
 * The reads are made while rendering the portal, so an implementation is
 * expected to degrade rather than throw: a portal that loses its next
 * payment date is better than one that 500s. The writes carry out what the
 * customer asked for, so they throw, and the caller tells the customer it
 * did not happen.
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
     * The price as Paddle has it: its billing cycle, trial period, quantity
     * limits and status.
     *
     * Unlike the reads the portal renders from, this one does not degrade:
     * it is for checking configuration, where an answer that hid a failure
     * would be worse than none.
     *
     * @return array<string, mixed>
     *
     * @throws \Laravel\Paddle\Exceptions\PaddleException
     */
    public function price(string $priceId): array;

    /**
     * The customer's credit balances, one per currency they have held
     * credit in.
     *
     * @return array<int, array<string, mixed>>
     */
    public function creditBalances(string $customerId): array;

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

    /**
     * Create the Paddle customer that will bill the given billable.
     */
    public function createCustomer(Billable $billable): Customer;

    /**
     * Move the subscription onto the given prices, billing the change as
     * the proration behavior says.
     *
     * @param  array<int|string, int|string>  $items  Price IDs, or price IDs keyed to quantities.
     */
    public function swap(Subscription $subscription, array $items, string $prorationBehavior): void;

    /**
     * Cancel the subscription now, or when its billing period ends.
     */
    public function cancel(Subscription $subscription, bool $immediately = false): void;

    /**
     * Call off a cancellation scheduled for the end of the period.
     */
    public function stopCancelation(Subscription $subscription): void;

    /**
     * Pause the subscription now, or when its billing period ends.
     */
    public function pause(Subscription $subscription, bool $immediately = false): void;

    /**
     * Start a paused subscription billing again, or call off a pause that
     * has not taken effect yet.
     */
    public function resume(Subscription $subscription): void;

    /**
     * Create the transaction a checkout captures a new payment method with.
     *
     * @return array<string, mixed>
     */
    public function paymentMethodUpdateTransaction(Subscription $subscription): array;

    /**
     * The URL of the transaction's invoice PDF, if Paddle has issued one.
     */
    public function invoicePdf(Transaction $transaction): ?string;
}
