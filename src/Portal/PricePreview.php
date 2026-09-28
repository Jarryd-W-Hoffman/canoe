<?php

namespace BillKit\Portal;

use Illuminate\Support\Arr;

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
    public static function fromPaddle(object $preview): self
    {
        return new self(
            priceId: $preview->price()->id,
            formattedTotal: $preview->total(),
            rawTotal: $preview->rawTotal(),
            currency: $preview->price()->currency()->getCode(),
            trial: self::trialLabel(Arr::get($preview->toArray(), 'price.trial_period')),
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

        return "{$frequency}-{$unit} free trial";
    }
}
