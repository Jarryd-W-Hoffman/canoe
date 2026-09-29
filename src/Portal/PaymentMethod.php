<?php

namespace BillKit\Portal;

use Illuminate\Contracts\Support\Arrayable;

/**
 * The payment method the portal reports a subscription will be billed on.
 */
/**
 * @implements Arrayable<string, mixed>
 */
final class PaymentMethod implements Arrayable
{
    /**
     * Display names for the payment method types Paddle reports.
     */
    private const TYPE_NAMES = [
        'alipay' => 'Alipay',
        'apple_pay' => 'Apple Pay',
        'blik' => 'BLIK',
        'google_pay' => 'Google Pay',
        'kakao_pay' => 'Kakao Pay',
        'mb_way' => 'MB WAY',
        'naver_pay' => 'Naver Pay',
        'payco' => 'Payco',
        'paypal' => 'PayPal',
        'pix' => 'Pix',
        'samsung_pay' => 'Samsung Pay',
        'upi' => 'UPI',
        'wechat_pay' => 'WeChat Pay',
    ];

    /**
     * Display names for the card brands Paddle reports.
     */
    private const CARD_BRANDS = [
        'american_express' => 'American Express',
        'diners_club' => 'Diners Club',
        'discover' => 'Discover',
        'jcb' => 'JCB',
        'mada' => 'Mada',
        'maestro' => 'Maestro',
        'mastercard' => 'Mastercard',
        'union_pay' => 'UnionPay',
        'visa' => 'Visa',
    ];

    private function __construct(
        public readonly bool $present,
        public readonly ?string $type = null,
        public readonly ?string $description = null,
        public readonly ?string $last4 = null,
        public readonly ?string $expiry = null,
        public readonly ?string $email = null,
    ) {}

    /**
     * No payment method is on file.
     */
    public static function none(): self
    {
        return new self(present: false);
    }

    /**
     * Build a payment method from Paddle's method details.
     *
     * @param  array<string, mixed>|null  $method
     */
    public static function fromPaddle(?array $method): self
    {
        if (! $method) {
            return self::none();
        }

        $type = $method['type'] ?? null;

        if ($card = $method['card'] ?? null) {
            return self::card($type, $card);
        }

        if ($paypal = $method['paypal'] ?? null) {
            return self::paypal($type, $paypal['email'] ?? null);
        }

        return new self(
            present: true,
            type: $type,
            description: match (true) {
                $type === 'korea_local' => __('billkit::messages.payment_method.korea_local'),
                isset(self::TYPE_NAMES[$type]) => self::TYPE_NAMES[$type],
                default => __('billkit::messages.payment_method.saved'),
            },
        );
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private static function card(?string $type, array $card): self
    {
        $brand = self::CARD_BRANDS[$card['type'] ?? 'unknown'] ?? __('billkit::messages.payment_method.unknown_card');

        $last4 = $card['last4'] ?? null;

        $expiry = sprintf('%02d/%d', $card['expiry_month'] ?? 0, $card['expiry_year'] ?? 0);

        return new self(
            present: true,
            type: $type,
            description: __('billkit::messages.payment_method.card', [
                'brand' => $brand,
                'last4' => $last4,
                'expiry' => $expiry,
            ]),
            last4: $last4,
            expiry: $expiry,
        );
    }

    private static function paypal(?string $type, ?string $email): self
    {
        return new self(
            present: true,
            type: $type,
            description: $email
                ? __('billkit::messages.payment_method.paypal_with_email', ['email' => $email])
                : __('billkit::messages.payment_method.paypal'),
            email: $email,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'hasPaymentMethod' => $this->present,
            'type' => $this->type,
            'description' => $this->description,
            'last4' => $this->last4,
            'expiry' => $this->expiry,
            'email' => $this->email,
        ];
    }
}
