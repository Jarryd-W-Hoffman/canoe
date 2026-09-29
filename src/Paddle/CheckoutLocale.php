<?php

namespace BillKit\Paddle;

use Illuminate\Support\Str;

/**
 * The language Paddle's checkout can open in for an application locale.
 *
 * Laravel names a locale however the application likes — "de", "de_DE",
 * "pt_BR" — while Paddle takes one of its own short list of codes, so the
 * locale is matched to the nearest Paddle has, if it has one at all.
 */
class CheckoutLocale
{
    /**
     * The locales Paddle's checkout supports, as Paddle writes them.
     *
     * @see https://developer.paddle.com/paddle-js/methods/paddle-checkout-open/
     */
    public const SUPPORTED = [
        'ar', 'zh-Hans', 'zh-TW', 'da', 'nl', 'en', 'fr', 'de', 'it', 'ja',
        'ko', 'no', 'pl', 'pt', 'pt-BR', 'tr', 'ru', 'es', 'sv',
    ];

    /**
     * Locales Paddle names differently, keyed by how an application might.
     *
     * Chinese is chosen by script rather than region, so the regions that
     * write Traditional characters go to "zh-TW" and the rest to "zh-Hans";
     * Norwegian Bokmål and Nynorsk are both Paddle's "no".
     */
    protected const ALIASES = [
        'zh' => 'zh-Hans',
        'zh-cn' => 'zh-Hans',
        'zh-sg' => 'zh-Hans',
        'zh-my' => 'zh-Hans',
        'zh-hans' => 'zh-Hans',
        'zh-tw' => 'zh-TW',
        'zh-hk' => 'zh-TW',
        'zh-mo' => 'zh-TW',
        'zh-hant' => 'zh-TW',
        'nb' => 'no',
        'nn' => 'no',
    ];

    /**
     * Paddle's code for the given locale, or null if it has no checkout in
     * that language.
     */
    public static function for(string $locale): ?string
    {
        // "pt_BR", "PT-br" and "pt-BR" are all the same locale.
        $normalized = Str::lower(str_replace('_', '-', $locale));

        // Most specific first, dropping a part at a time, so "zh-hant-hk"
        // is found as "zh-hant" before it is taken for plain "zh".
        $parts = explode('-', $normalized);

        $candidates = array_map(
            fn (int $length) => implode('-', array_slice($parts, 0, $length)),
            range(count($parts), 1),
        );

        foreach ($candidates as $candidate) {
            if (isset(self::ALIASES[$candidate])) {
                return self::ALIASES[$candidate];
            }

            foreach (self::SUPPORTED as $supported) {
                if (Str::lower($supported) === $candidate) {
                    return $supported;
                }
            }
        }

        return null;
    }
}
