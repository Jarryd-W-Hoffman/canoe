# Payable

A self-contained subscription billing portal for Laravel, powered by
[Paddle Billing](https://paddle.com) through
[Laravel Cashier Paddle](https://github.com/laravel/cashier-paddle).

Payable gives your application a ready-made, server-rendered billing portal
(Blade + Tailwind + Alpine) with plan cards, billing cycles, per-seat billing,
trials, invoices, and payment method updates — for `User` **or** `Team`
billables.

## Features

- Self-contained billing portal rendered as a Blade + Tailwind + Alpine app.
- Monthly / yearly plans with configurable "Save X%" incentives.
- Disabled features (`--`-prefixed) rendered as unavailable in the portal.
- Per-seat billing (`charge_per_seat`) with seat quantity controls.
- Free trials, configured as trial periods on your Paddle prices and advertised
  on the plan cards; the trial starts when a customer subscribes.
- Subscription checkout via `Paddle.Checkout.open()` plus a pending-checkout
  sync flow driven by Paddle webhooks.
- Plan changes with configurable proration behavior.
- Cancel / resume subscriptions.
- Payment method updates through `Paddle.Checkout.open({ transactionId })`.
- Invoice download (redirect to the Paddle invoice PDF).
- `subscribed` middleware alias for protecting routes.
- `User` and `Team` billables with per-type plans.
- Unit + feature tests via Pest and Testbench.

## Requirements

- PHP ^8.3
- Laravel ^11 | ^12 | ^13
- Laravel Cashier Paddle (`laravel/cashier-paddle`) with a Paddle Billing account

## Installation

```bash
composer require jarryd/payable
```

Then run the installer:

```bash
php artisan payable:install
```

The installer publishes the configuration, the Payable migration, the compiled
portal assets, and an `App\Providers\PayableServiceProvider` that you can use to
customize billable behavior. If you are on Laravel 11+, register the provider
in `bootstrap/providers.php`:

```php
'providers' => [
    ...
    App\Providers\PayableServiceProvider::class,
],
```

### Configure Cashier Paddle

Payable builds on Cashier Paddle, which you must configure separately:

```bash
php artisan vendor:publish --tag="cashier-config"
php artisan vendor:publish --tag="cashier-migrations"
php artisan migrate
```

Register Cashier's webhook routes in one of your service providers:

```php
use Laravel\Paddle\Cashier;

Cashier::routes();
```

Then set your Paddle credentials in `.env`:

```env
PADDLE_SANDBOX=true
PADDLE_API_KEY=your_sandbox_api_key_or_secret
PADDLE_CLIENT_SIDE_TOKEN=your_sandbox_client_side_token
PADDLE_WEBHOOK_SECRET=your_sandbox_webhook_secret
```

> For production, set `PADDLE_SANDBOX=false` and use your live API key, client
> side token, and webhook secret.

### Paddle Dashboard Setup

1. Create your subscription plans in the [Paddle Dashboard][paddle-dashboard]
   and note the generated Price IDs.
2. Configure the `transaction.completed` webhook to `https://your-app.com/paddle/webhook`
   with your webhook secret. Cashier keeps your local `subscriptions` and
   `transactions` tables in sync with these webhook events.
3. Put your Price IDs in `config/payable.php`.

## Configuration

```php
// config/payable.php

'path' => env('PAYABLE_PATH', 'billing'),
'middleware' => ['web', 'auth'],
'prorates' => env('PAYABLE_PRORATES', 'prorated_immediately'),

'brand' => [
    'color' => env('PAYABLE_BRAND_COLOR', '#10b981'),
    'logo' => null,
],

'dashboard_url' => env('PAYABLE_DASHBOARD_URL', '/dashboard'),
'terms_url' => env('PAYABLE_TERMS_URL'),
'privacy_url' => env('PAYABLE_PRIVACY_URL'),
```

### Billables

```php
'billables' => [
    'user' => [
        'model' => App\Models\User::class,
        'resolver' => fn ($request) => $request->user(),
        'authorize' => fn ($request, $billable) =>
            $request->user()?->getKey() === $billable->getKey(),
        'dashboard_url' => '/dashboard',
        'seat_name' => 'seat',
        'charge_per_seat' => false,
        'plans' => [
            [
                'name' => 'Pro',
                'short_description' => 'Best for growing teams',
                'monthly_id' => 'pri_monthly_pro',
                'yearly_id' => 'pri_yearly_pro',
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
```

Plan keys:

| Key                   | Description                                                            |
| --------------------- | ---------------------------------------------------------------------- |
| `name`                | The plan display name.                                                 |
| `short_description`   | Optional one-line description shown on the plan card.                  |
| `monthly_id` / `yearly_id` | The Paddle Price IDs for each billing cycle. Only configure one to offer a single interval. |
| `features`            | Feature bullets. Prefix with `--` to render it as an unavailable feature. |
| `monthly_incentive`   | Optional incentive text for the monthly interval (e.g. "Save 2 months"). |
| `yearly_incentive`    | Optional incentive text for the yearly interval (e.g. "Save 2 months"). |
| `options`             | Arbitrary per-plan options accessible via `$plan->options()`.           |
| `archived`            | Hide the plan from new subscriptions while keeping existing subs active. |

## Usage

### Add the Billable trait

```php
use Payable\Billable;

class User extends Authenticatable
{
    use Billable;
}
```

Adding the trait automatically creates a Paddle customer when the model is
created.

### Access the billing portal

Visit `https://your-app.com/billing`. From your application, link to it with:

```blade
<a href="{{ route('payable.portal') }}">Billing</a>
```

### Guard routes with the `subscribed` middleware

```php
use Illuminate\Support\Facades\Route;

Route::middleware(['subscribed'])->group(function () {
    // Only reachable while subscribed...
});
```

Requests to these routes from unsubscribed billables are redirected to the
billing portal (or return a `402 Payment Required` JSON response).

### Protecting routes for Team billing

For a `Team` billable, the resolver and authorize callbacks let you resolve the
team from the request and verify the acting user has access:

```php
'team' => [
    'model' => App\Models\Team::class,
    'resolver' => fn ($request) =>
        $request->user()?->currentTeam ?? $request->route('team'),
    'authorize' => fn ($request, $team) =>
        $request->user() && ($request->user()->ownsTeam($team) ||
                             $request->user()->belongsToTeam($team)),
    // ...
    'charge_per_seat' => true,
    'seat_name' => 'member',
],
```

You can scope the portal to a specific billable with the route parameters:

```
GET /billing/{type}/{id}
```

For example, `/billing/team/1` renders the billing portal for team `1`, passing
the `authorize` callback.

### Per-seat billing

Set `charge_per_seat` to `true` on the billable. The portal shows seat
quantity controls; the selected quantity is used as the checkout `quantity`
and stored on the subscription item when swapping.

### Customizing plan eligibility

In `App\Providers\PayableServiceProvider`:

```php
use Payable\Payable;

Payable::billable(App\Models\User::class)
    ->checkPlanEligibility(function ($billable, $plan) {
        // Throw a ValidationException to prevent the switch.
    });
```

### Publishing the views

To customize the portal views:

```bash
php artisan payable:install --views
php artisan vendor:publish --tag="payable-views"
```

Published views live in `resources/views/vendor/payable`.

### Rebuilding the published assets

```bash
composer build
```

This compiles the Tailwind CSS and Alpine JS into `public/vendor/payable/` and
requires Node/npm. Rebuild after modifying `resources/css` or `resources/js`.

## How it works

1. The portal page is server-rendered with the current state:
   - plans + pricing previews (via `previewPrices`)
   - the billable's subscription state and trial
   - paginated invoices (the upcoming invoice pinned to the top counts as the first item on page 1) and last/next payment
   - the Paddle.js initialization (`environment` + `client_side_token`)
2. Subscribing or changing plans calls a JSON endpoint that returns a
   `Paddle.Checkout.open(...)` configuration for an overlay checkout.
3. On checkout completion, the frontend records the returned `checkout_id`
   via `POST /payable/pending-checkout` and polls `GET /payable/status`.
4. When Paddle delivers the subscription webhook, Cashier creates the local
   subscription; Payable clears the pending checkout id (and cancels any
   sibling active subscriptions) and the page reloads into the subscribed
   state.
5. The portal shows the payment method recorded on the subscription's latest
   completed `subscription_payment_method_change` transaction — Paddle does not
   expose these in the customer's saved payment methods list — falling back to
   the saved methods for subscriptions that never changed their method.
6. Past-due subscriptions can update their payment method from the portal to
   retry a failed payment; the update checkout collects the past-due balance
   alongside the new method.

## Tests

```bash
composer test
```

The suite uses Testbench + Pest with an in-memory SQLite database and fakes all
outbound Paddle API calls.

[paddle-dashboard]: https://vendor.paddle.com