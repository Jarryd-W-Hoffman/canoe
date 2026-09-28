<?php

namespace BillKit\Portal;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Laravel\Paddle\Cashier;

/**
 * The transaction Paddle will raise next for a subscription, shown at the
 * top of the invoice list before it has actually been billed.
 */
/**
 * @implements Arrayable<string, mixed>
 */
final class UpcomingInvoice implements Arrayable
{
    /**
     * @param  string|null  $due  What the customer will be charged, after any credit.
     * @param  string|null  $total  The renewal's price, before credit.
     * @param  string|null  $credit  The account credit that pays part or all of it, if any.
     */
    public function __construct(
        public readonly ?string $startsAt,
        public readonly ?string $endsAt,
        public readonly ?string $due,
        public readonly ?string $currency,
        public readonly ?string $total = null,
        public readonly ?string $credit = null,
        public readonly bool $coveredByCredit = false,
    ) {}

    /**
     * Build the upcoming invoice from Paddle's next transaction.
     *
     * @param  array<string, mixed>|null  $transaction
     */
    public static function fromPaddle(?array $transaction): ?self
    {
        if (! $transaction) {
            return null;
        }

        $currency = Arr::get($transaction, 'details.totals.currency_code');

        $due = Arr::get($transaction, 'details.totals.grand_total');

        $total = Arr::get($transaction, 'details.totals.total');

        $credit = (int) Arr::get($transaction, 'details.totals.credit', 0);

        // Paddle pays a renewal from the customer's credit balance first —
        // credit from a prorated downgrade, say — and grand_total is what is
        // left to charge. Shown alone, a renewal paid by credit reads as a
        // free plan, so the price and the credit travel with it.
        $format = fn (mixed $amount) => is_null($amount) ? null : Cashier::formatAmount((int) $amount, $currency);

        return new self(
            startsAt: Arr::get($transaction, 'billing_period.starts_at'),
            endsAt: Arr::get($transaction, 'billing_period.ends_at'),
            due: $format($due),
            currency: $currency,
            total: $format($total ?? $due),
            credit: $credit > 0 ? $format($credit) : null,
            coveredByCredit: $credit > 0 && (int) $due === 0,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'startsAt' => $this->startsAt,
            'endsAt' => $this->endsAt,
            'due' => $this->due,
            'total' => $this->total,
            'credit' => $this->credit,
            'coveredByCredit' => $this->coveredByCredit,
            'currency' => $this->currency,
        ];
    }

    /**
     * The representation used for the pinned row in the invoice list.
     *
     * @return array<string, mixed>
     */
    public function toListRow(): array
    {
        return [
            'upcoming' => true,
            'startsAt' => $this->startsAt,
            'endsAt' => $this->endsAt,
            'due' => $this->due,
            'total' => $this->total,
            'credit' => $this->credit,
            'coveredByCredit' => $this->coveredByCredit,
        ];
    }
}
