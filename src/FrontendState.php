<?php

namespace Payable;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Paddle\Cashier;
use Laravel\Paddle\Subscription;
use Laravel\Paddle\Transaction;

class FrontendState
{
    /**
     * Get the frontend state for the given billable.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public static function for($billable, Request $request)
    {
        $type = Payable::guessBillableType($billable);

        $configuration = Payable::billable($type);

        $planInventory = $configuration->plans();

        $subscription = $billable->subscription();

        $currentPlan = $billable->sparkPlan();

        $currentInterval = $subscription && $currentPlan
            ? $currentPlan->priceForInterval('yearly') === optional($subscription->items->first())->price_id
                ? 'yearly'
                : 'monthly'
            : null;

        $pricePreviews = static::pricePreviews($billable, $planInventory, $request);

        $upcoming = static::upcomingInvoice($subscription);

        return [
            'state' => static::state($billable, $subscription),
            'subscribed' => (bool) $billable->subscribed(),
            'currentPlan' => $currentPlan ? static::planToArray($currentPlan, $currentInterval, $pricePreviews) : null,
            'currentInterval' => $currentInterval,
            'defaultInterval' => $currentInterval ?? 'monthly',
            'plans' => [
                'monthly' => $planInventory->available('monthly')
                    ->map(fn (Plan $plan) => static::planToArray($plan, 'monthly', $pricePreviews))->values(),
                'yearly' => $planInventory->available('yearly')
                    ->map(fn (Plan $plan) => static::planToArray($plan, 'yearly', $pricePreviews))->values(),
            ],
            'trial' => [
                'onTrial' => (bool) ($subscription?->onTrial()),
                'endsAt' => $subscription?->trial_ends_at?->toDateTimeString(),
            ],
            'customer' => [
                'cancelsAt' => $subscription?->ends_at?->toDateTimeString(),
                'pausedAt' => $subscription?->paused_at?->toDateTimeString(),
            ],
            'seat' => [
                'enabled' => $billable->chargePerSeat(),
                'count' => $billable->seatCount(),
                'label' => $billable->seatName(),
            ],
            'invoices' => static::invoices($billable, $type, $upcoming),
            'paymentMethod' => static::paymentMethod($billable, $subscription),
            'lastPayment' => static::payment($billable->subscription()?->lastPayment()),
            'nextPayment' => static::payment(static::nextPayment($billable->subscription())),
            'upcomingInvoice' => $upcoming,
            'pendingCheckoutId' => $billable->pendingCheckoutId(),
            'paddle' => Payable::paddleConfiguration(),
            'portalPath' => Payable::path(),
            'dashboardUrl' => $configuration->dashboardUrl(),
            'termsUrl' => Payable::termsUrl(),
            'privacyUrl' => Payable::privacyUrl(),
            'brandColor' => Payable::brandColor(),
            'brandLogo' => Payable::brandLogo(),
        ];
    }

    /**
     * Determine the current portal state for the billable.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Laravel\Paddle\Subscription|null  $subscription
     * @return string
     */
    protected static function state($billable, $subscription)
    {
        if ($subscription) {
            if ($subscription->onGracePeriod()) {
                return 'onGracePeriod';
            }

            if ($subscription->paused()) {
                return 'paused';
            }

            if ($subscription->onTrial()) {
                return 'trialing';
            }

            if ($subscription->pastDue()) {
                return 'past_due';
            }

            if ($subscription->valid()) {
                return 'active';
            }
        }

        return $billable->pendingCheckoutId()
            ? 'pending'
            : 'none';
    }

    /**
     * Get the price previews for the billable's plans.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Payable\PlanInventory  $inventory
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Support\Collection
     */
    protected static function pricePreviews($billable, PlanInventory $inventory, Request $request)
    {
        $priceIds = $inventory->all()
            ->map(fn (Plan $plan) => $plan->priceForInterval($plan->interval))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($priceIds)) {
            return collect();
        }

        return $billable->previewPrices($priceIds, [
            'customer_ip_address' => $request->ip(),
        ])->map(function ($preview) {
            return [
                'priceId' => $preview->price()->id,
                'formattedTotal' => $preview->total(),
                'rawTotal' => $preview->rawTotal(),
                'currency' => $preview->price()->currency()->getCode(),
                'trial' => static::trialLabel(Arr::get($preview->toArray(), 'price.trial_period')),
            ];
        });
    }

    /**
     * Humanize a Paddle trial period into an advertisement label.
     *
     * @param  array|null  $period
     * @return string|null
     */
    protected static function trialLabel(?array $period)
    {
        $frequency = (int) ($period['frequency'] ?? 0);

        if ($frequency < 1) {
            return null;
        }

        $interval = $period['interval'] ?? 'day';

        $unit = match ($interval) {
            'week' => 'week',
            'month' => 'month',
            default => 'day',
        };

        return "{$frequency}-{$unit} free trial";
    }

    /**
     * Convert a plan to an array representation for the portal.
     *
     * @param  \Payable\Plan  $plan
     * @param  string  $interval
     * @param  \Illuminate\Support\Collection  $pricePreviews
     * @return array
     */
    protected static function planToArray(Plan $plan, $interval, Collection $pricePreviews)
    {
        $priceId = $plan->priceForInterval($interval);

        $preview = $pricePreviews->firstWhere('priceId', $priceId);

        return [
            'name' => $plan->name,
            'interval' => $interval,
            'shortDescription' => $plan->shortDescription,
            'features' => $plan->features(),
            'unavailableFeatures' => collect($plan->features)
                ->filter(fn (string $feature) => $plan->featureUnavailable($feature))
                ->map(fn (string $feature) => ltrim($feature, '- '))
                ->values(),
            'incentive' => $plan->incentiveForInterval($interval),
            'trial' => $preview['trial'] ?? null,
            'options' => $plan->options(),
            'price' => $preview['formattedTotal'] ?? null,
            'rawTotal' => $preview['rawTotal'] ?? null,
            'currency' => $preview['currency'] ?? null,
        ];
    }

    /**
     * Get the paginated invoices for the billable.
     *
     * The upcoming invoice occupies the first slot on the first page, so it
     * counts toward the per-page total and the offset accounts for that slot
     * on subsequent pages.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  string  $type
     * @param  array|null  $upcoming
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    protected static function invoices($billable, $type, $upcoming = null)
    {
        $perPage = 5;

        $page = Paginator::resolveCurrentPage();

        $query = $billable->transactions()
            ->where('status', Transaction::STATUS_COMPLETED)
            ->whereNotNull('invoice_number')
            ->where('invoice_number', '<>', '')
            ->orderByDesc('billed_at');

        $total = $query->count() + ($upcoming ? 1 : 0);

        if ($upcoming && $page === 1) {
            $offset = 0;
            $limit = $perPage - 1;
        } elseif ($upcoming) {
            $offset = (($page - 1) * $perPage) - 1;
            $limit = $perPage;
        } else {
            $offset = ($page - 1) * $perPage;
            $limit = $perPage;
        }

        $invoices = $query
            ->offset(max(0, $offset))
            ->limit($limit)
            ->get()
            ->map(function (Transaction $transaction) use ($billable, $type) {
                return [
                    'number' => $transaction->invoice_number,
                    'total' => $transaction->total(),
                    'tax' => $transaction->tax(),
                    'billedAt' => $transaction->billed_at?->toDateString(),
                    'status' => $transaction->status,
                    'downloadUrl' => route('payable.invoices.download', [
                        'type' => $type,
                        'id' => $billable->getKey(),
                        'transaction' => $transaction->getKey(),
                    ]),
                ];
            });

        $items = $invoices->all();

        if ($upcoming && $page === 1) {
            array_unshift($items, [
                'upcoming' => true,
                'startsAt' => $upcoming['startsAt'],
                'endsAt' => $upcoming['endsAt'],
                'due' => $upcoming['due'],
            ]);
        }

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }

    /**
     * Get the customer's current payment method for the portal.
     *
     * Paddle does not expose payment methods captured by a payment method
     * update transaction through the customer's saved payment methods list,
     * so the subscription's latest completed payment method change
     * transaction is the authoritative source. Falls back to the customer's
     * saved payment methods for subscriptions that have never changed their
     * payment method.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Laravel\Paddle\Subscription|null  $subscription
     * @return array
     */
    protected static function paymentMethod($billable, $subscription)
    {
        $empty = static::emptyPaymentMethod();

        $customerId = $billable->paddleId();

        if (! $customerId) {
            return $empty;
        }

        $method = static::latestPaymentMethod($subscription);

        if (! $method) {
            try {
                $method = collect(Cashier::api('GET', "customers/{$customerId}/payment-methods")['data'] ?? [])->first();
            } catch (\Throwable $e) {
                report($e);

                return $empty;
            }
        }

        if (! $method) {
            return $empty;
        }

        return static::formatPaymentMethod($method);
    }

    /**
     * Get the payment method stored on the subscription via its latest
     * completed payment method change transaction.
     *
     * @param  \Laravel\Paddle\Subscription|null  $subscription
     * @return array|null
     */
    protected static function latestPaymentMethod($subscription)
    {
        if (! $subscription || ! $subscription->paddle_id) {
            return null;
        }

        try {
            $transactions = Cashier::api('GET', 'transactions', [
                'subscription_id' => $subscription->paddle_id,
                'status' => 'completed',
                'origin' => 'subscription_payment_method_change',
            ])['data'] ?? [];
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        $latest = collect($transactions)
            ->sortByDesc('created_at')
            ->first();

        $payments = $latest['payments'] ?? [];

        if (empty($payments)) {
            return null;
        }

        return collect($payments)->last()['method_details'] ?? null;
    }

    /**
     * Format a payment method entity for the portal.
     *
     * @param  array  $method
     * @return array
     */
    protected static function formatPaymentMethod(array $method)
    {
        $type = $method['type'] ?? null;

        $card = $method['card'] ?? null;

        $paypal = $method['paypal'] ?? null;

        if ($card) {
            $brand = static::cardBrand($card['type'] ?? 'unknown');

            $last4 = $card['last4'] ?? null;

            $expiry = sprintf('%02d/%d', $card['expiry_month'] ?? 0, $card['expiry_year'] ?? 0);

            return [
                'hasPaymentMethod' => true,
                'type' => $type,
                'description' => sprintf('a %s credit card ending in %s that expires on %s', $brand, $last4, $expiry),
                'last4' => $last4,
                'expiry' => $expiry,
                'email' => null,
            ];
        }

        if ($paypal) {
            return [
                'hasPaymentMethod' => true,
                'type' => $type,
                'description' => 'PayPal'.(($paypal['email'] ?? null) ? " ({$paypal['email']})" : ''),
                'last4' => null,
                'expiry' => null,
                'email' => $paypal['email'] ?? null,
            ];
        }

        return [
            'hasPaymentMethod' => true,
            'type' => $type,
            'description' => static::paymentMethodName($type),
            'last4' => null,
            'expiry' => null,
            'email' => null,
        ];
    }

    /**
     * Get an empty payment method representation.
     *
     * @return array
     */
    protected static function emptyPaymentMethod()
    {
        return [
            'hasPaymentMethod' => false,
            'type' => null,
            'description' => null,
            'last4' => null,
            'expiry' => null,
            'email' => null,
        ];
    }

    /**
     * Get the display name for a payment method type.
     *
     * @param  string|null  $type
     * @return string
     */
    protected static function paymentMethodName($type)
    {
        return [
            'alipay' => 'Alipay',
            'apple_pay' => 'Apple Pay',
            'blik' => 'BLIK',
            'google_pay' => 'Google Pay',
            'kakao_pay' => 'Kakao Pay',
            'korea_local' => 'A Korean payment method',
            'mb_way' => 'MB WAY',
            'naver_pay' => 'Naver Pay',
            'payco' => 'Payco',
            'paypal' => 'PayPal',
            'pix' => 'Pix',
            'samsung_pay' => 'Samsung Pay',
            'upi' => 'UPI',
            'wechat_pay' => 'WeChat Pay',
        ][$type] ?? 'a saved payment method';
    }

    /**
     * Get the display name for a card brand.
     *
     * @param  string  $type
     * @return string
     */
    protected static function cardBrand($type)
    {
        return [
            'american_express' => 'American Express',
            'diners_club' => 'Diners Club',
            'discover' => 'Discover',
            'jcb' => 'JCB',
            'mada' => 'Mada',
            'maestro' => 'Maestro',
            'mastercard' => 'Mastercard',
            'union_pay' => 'UnionPay',
            'visa' => 'Visa',
        ][$type] ?? 'card';
    }

    /**
     * Convert a payment object to an array representation.
     *
     * @param  \Laravel\Paddle\Payment|null  $payment
     * @return array|null
     */
    protected static function payment($payment)
    {
        if (! $payment) {
            return null;
        }

        return [
            'amount' => $payment->amount(),
            'currency' => $payment->currency,
            'date' => $payment->date()?->toDateTimeString(),
        ];
    }

    /**
     * Get the next payment for the subscription.
     *
     * Queries the Paddle API, so guard against stale or invalid
     * subscription references rather than breaking the portal.
     *
     * @param  \Laravel\Paddle\Subscription|null  $subscription
     * @return \Laravel\Paddle\Payment|null
     */
    protected static function nextPayment($subscription)
    {
        if (! $subscription) {
            return null;
        }

        try {
            return $subscription->nextPayment();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Get the upcoming invoice for the subscription.
     *
     * Includes the billing period and amount due for the next transaction.
     * Queries the Paddle API, so guard against stale or invalid subscription
     * references rather than breaking the portal.
     *
     * @param  \Laravel\Paddle\Subscription|null  $subscription
     * @return array|null
     */
    protected static function upcomingInvoice($subscription)
    {
        if (! $subscription || ! $subscription->paddle_id) {
            return null;
        }

        try {
            $transaction = Arr::get($subscription->asPaddleSubscription('next_transaction'), 'next_transaction');
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (! $transaction) {
            return null;
        }

        $currency = Arr::get($transaction, 'details.totals.currency_code');

        return [
            'startsAt' => Arr::get($transaction, 'billing_period.starts_at'),
            'endsAt' => Arr::get($transaction, 'billing_period.ends_at'),
            'due' => static::formatAmount(Arr::get($transaction, 'details.totals.grand_total'), $currency),
            'currency' => $currency,
        ];
    }

    /**
     * Format an amount for the given currency using Cashier.
     *
     * @param  int|string|null  $amount
     * @param  string|null  $currency
     * @return string|null
     */
    protected static function formatAmount($amount, $currency)
    {
        if (is_null($amount)) {
            return null;
        }

        return Cashier::formatAmount((int) $amount, $currency);
    }
}