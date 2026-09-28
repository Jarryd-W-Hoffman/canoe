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
    public function __construct(
        public readonly ?string $startsAt,
        public readonly ?string $endsAt,
        public readonly ?string $due,
        public readonly ?string $currency,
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

        $total = Arr::get($transaction, 'details.totals.grand_total');

        return new self(
            startsAt: Arr::get($transaction, 'billing_period.starts_at'),
            endsAt: Arr::get($transaction, 'billing_period.ends_at'),
            due: is_null($total) ? null : Cashier::formatAmount((int) $total, $currency),
            currency: $currency,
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
        ];
    }
}
