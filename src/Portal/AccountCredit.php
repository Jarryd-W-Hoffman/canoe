<?php

namespace BillKit\Portal;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Laravel\Paddle\Cashier;

/**
 * The account credit a customer has to spend, as the portal shows it.
 *
 * Paddle keeps a balance per currency a customer has held credit in, and
 * keeps it after it is spent, so only balances with credit available are
 * shown. Paddle spends it on renewals and plan changes before charging the
 * customer's card, but not on a new checkout.
 *
 * @implements Arrayable<int, array<string, string>>
 */
final class AccountCredit implements Arrayable
{
    /**
     * @param  array<int, array{amount: string, currency: string}>  $balances
     */
    private function __construct(
        private readonly array $balances,
    ) {}

    /**
     * Build the credit from Paddle's balances, or nothing when there is none
     * to spend.
     *
     * @param  array<int, array<string, mixed>>  $balances
     */
    public static function fromPaddle(array $balances): ?self
    {
        $available = [];

        foreach ($balances as $balance) {
            $amount = (int) Arr::get($balance, 'balance.available', 0);
            $currency = Arr::get($balance, 'currency_code');

            if ($amount > 0 && is_string($currency)) {
                $available[] = [
                    'amount' => Cashier::formatAmount($amount, $currency),
                    'currency' => $currency,
                ];
            }
        }

        return $available === [] ? null : new self($available);
    }

    /**
     * @return array<int, array{amount: string, currency: string}>
     */
    public function toArray(): array
    {
        return $this->balances;
    }
}
