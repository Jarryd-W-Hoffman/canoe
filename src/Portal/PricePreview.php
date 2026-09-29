<?php

namespace BillKit\Portal;

use Illuminate\Support\Arr;
use Laravel\Paddle\PricePreview as CashierPricePreview;

/**
 * What one Paddle price costs this customer, in their own currency.
 */
final class PricePreview
{
    public function __construct(
        public readonly string $priceId,
        public readonly ?string $formattedTotal = null,
        public readonly int|string|null $rawTotal = null,
        public readonly ?string $currency = null,
        public readonly ?string $trial = null,
    ) {}

    /**
     * Build a preview from one of Cashier's price preview line items.
     */
    public static function fromPaddle(CashierPricePreview $preview): self
    {
        $data = $preview->toArray();

        return new self(
            priceId: (string) Arr::get($data, 'price.id'),
            formattedTotal: $preview->total(),
            rawTotal: $preview->rawTotal(),
            currency: $preview->price()->currency()->getCode(),
            trial: self::trialLabel(Arr::get($data, 'price.trial_period')),
        );
    }

    /**
     * Turn a Paddle trial period into the copy advertised on a plan card.
     *
     * @param  array<string, mixed>|null  $period
     */
    public static function trialLabel(?array $period): ?string
    {
        $frequency = (int) ($period['frequency'] ?? 0);

        if ($frequency < 1) {
            return null;
        }

        $unit = match ($period['interval'] ?? 'day') {
            'week' => 'week',
            'month' => 'month',
            default => 'day',
        };

        return trans_choice("billkit::messages.trial.{$unit}", $frequency);
    }
}
