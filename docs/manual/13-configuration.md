# Configuration reference

Every setting in `config/canoe.php`, with its environment variable and default. The installer publishes the file; after that it's yours, and package updates don't change it.

## Settings

| Setting | Environment variable | Default | What it does |
| --- | --- | --- | --- |
| `path` | `CANOE_PATH` | `billing` | Where the portal lives: `/billing`. |
| `middleware` | | `['web', 'auth']` | Middleware on every portal route. `web` is needed for sessions and CSRF. |
| `prorates` | `CANOE_PRORATES` | `prorated_immediately` | How a plan change is billed. See [Changing plans](07-changing-plans.md#how-a-change-is-billed). |
| `cache.store` | `CANOE_CACHE_STORE` | your default store | Where Paddle's answers are cached. |
| `cache.ttl` | `CANOE_CACHE_TTL` | `0` (off) | Seconds to cache Paddle's answers. See [Caching](12-customizing.md#caching-paddles-answers). |
| `pending_checkout_ttl` | `CANOE_PENDING_CHECKOUT_TTL` | `600` | Seconds to wait on a checkout's webhook before giving up. `0` waits forever. See [Checkout](04-checkout.md#waiting-on-the-webhook). |
| `cancellation` | `CANOE_CANCELLATION` | `end_of_period` | `end_of_period`, `immediately` or `customer_choice`. See [Cancelling](08-cancelling-and-pausing.md#cancelling). |
| `pausing` | `CANOE_PAUSING` | `off` | `off`, `end_of_period` or `immediately`. See [Pausing](08-cancelling-and-pausing.md#pausing). |
| `past_due_access` | `CANOE_PAST_DUE_ACCESS` | `false` | Let past-due customers through `subscribed` while Paddle retries. See [Protecting routes](10-protecting-routes.md#when-a-payment-fails). |
| `checkout_locale` | `CANOE_CHECKOUT_LOCALE` | `app` | The checkout's language: `app`, a Paddle locale code, or `null` for the browser's. |
| `brand.color` | `CANOE_BRAND_COLOR` | `#10b981` | The accent color. |
| `brand.logo` | `CANOE_BRAND_LOGO` | none | A logo for the header. |
| `brand.logo_dark` | `CANOE_BRAND_LOGO_DARK` | none | The logo shown in dark mode. |
| `brand.display` | `CANOE_BRAND_DISPLAY` | `both` | `both`, `logo` or `name`. |
| `dashboard_url` | `CANOE_DASHBOARD_URL` | `/dashboard` | Where **Return to application** goes. |
| `terms_url` | `CANOE_TERMS_URL` | none | A footer link to your terms. |
| `privacy_url` | `CANOE_PRIVACY_URL` | none | A footer link to your privacy policy. |
| `billables` | | a `user` billable | Who pays, and their plans. See [Billables and teams](11-billables-and-teams.md) and [Plans and prices](03-plans-and-prices.md). |

## A full example

```php
// config/canoe.php

return [
    'path' => env('CANOE_PATH', 'billing'),
    'middleware' => ['web', 'auth'],
    'prorates' => env('CANOE_PRORATES', 'prorated_immediately'),

    'cache' => [
        'store' => env('CANOE_CACHE_STORE'),
        'ttl' => (int) env('CANOE_CACHE_TTL', 0),
    ],

    'pending_checkout_ttl' => (int) env('CANOE_PENDING_CHECKOUT_TTL', 600),
    'cancellation' => env('CANOE_CANCELLATION', 'end_of_period'),
    'pausing' => env('CANOE_PAUSING', 'off'),
    'past_due_access' => (bool) env('CANOE_PAST_DUE_ACCESS', false),
    'checkout_locale' => env('CANOE_CHECKOUT_LOCALE', 'app'),

    'brand' => [
        'color' => env('CANOE_BRAND_COLOR', '#10b981'),
        'logo' => env('CANOE_BRAND_LOGO'),
        'logo_dark' => env('CANOE_BRAND_LOGO_DARK'),
        'display' => env('CANOE_BRAND_DISPLAY', 'both'),
    ],

    'dashboard_url' => env('CANOE_DASHBOARD_URL', '/dashboard'),
    'terms_url' => env('CANOE_TERMS_URL'),
    'privacy_url' => env('CANOE_PRIVACY_URL'),

    'billables' => [
        'user' => [
            'model' => App\Models\User::class,
            'dashboard_url' => '/dashboard',
            'seat_name' => 'seat',
            'charge_per_seat' => false,
            'max_seats' => 100,
            'allow_trials' => true,
            'plans' => [
                [
                    'name' => 'Pro',
                    'short_description' => 'Best for growing teams',
                    'monthly_id' => env('CANOE_PRO_MONTHLY'),
                    'yearly_id' => env('CANOE_PRO_YEARLY'),
                    'features' => [
                        'Unlimited projects',
                        'Priority support',
                        '-- Custom domains',
                    ],
                    'monthly_incentive' => null,
                    'yearly_incentive' => 'Save 2 months',
                    'options' => [],
                    'archived' => false,
                ],
            ],
        ],
    ],
];
```

## Things to know

- **Keep it data.** The file has no closures, so `php artisan config:cache` works. Resolvers, authorization and plan vetoes go in `App\Providers\CanoeServiceProvider`.
- **Price IDs from the environment.** Sandbox and production prices have different IDs, so read them with `env()`. A plan whose price IDs aren't set isn't offered.
- **Check what's in effect:** `php artisan about` lists Canoe's settings, including how new subscriptions will be settled (on the queue, or inline on `sync`).

## See also

- [Getting started](01-getting-started.md) · [Customizing](12-customizing.md)
