# Getting started

Canoe adds a complete billing portal to a Laravel application. Your customers choose a plan, pay through Paddle's checkout, and come back to change plan, update their card, cancel or download invoices. You describe your plans in a config file, and Canoe does the rest.

![A new customer's portal: three plan cards with monthly prices, a 14-day free trial on Starter, and a Subscribe button on each.](images/new-customer.png)

## How it fits together

```mermaid
flowchart LR
    C["Your customer"] -->|"opens /billing"| P["Canoe's portal<br/>(Inertia + React)"]
    P -->|"subscribe, change,<br/>cancel, pause"| S["Canoe's services"]
    S -->|"API calls"| PD["Paddle Billing"]
    PD -->|"webhooks"| CA["Cashier Paddle"]
    CA -->|"customers, subscriptions,<br/>transactions tables"| DB[("Your database")]
    S -->|"reads"| DB
```

- **Paddle** is the source of truth for money: prices, checkouts, payments, invoices.
- **[Cashier Paddle](https://github.com/laravel/cashier-paddle)** listens to Paddle's webhooks and keeps a copy of each customer's subscription in your database.
- **Canoe** is the portal on top: it reads that copy, asks Paddle for what it doesn't hold (prices, the next payment, the card on file), and sends your customers' changes to Paddle.

The portal is a self-contained Inertia 3 application. It ships its own root template, its own compiled bundle and its own Inertia middleware, used only on Canoe's own routes. Your application doesn't need to use Inertia, and if it already does, Canoe leaves its root view, shared props and middleware alone.

## Requirements

- **PHP 8.3** or later. The test suite itself needs 8.4, as Pest 5 does; the package runs on 8.3, and static analysis covers the whole range.
- **Laravel 13**
- **Laravel Cashier Paddle**, with a Paddle Billing account (a [sandbox account](https://sandbox-vendors.paddle.com/signup) is free)

Canoe pulls in `inertiajs/inertia-laravel` and registers Inertia itself, so it works whether or not your application uses Inertia and whether or not package discovery is on.

## Install Canoe

1. Require the package:

   ```bash
   composer require jarryd/canoe
   ```

2. Run the installer:

   ```bash
   php artisan canoe:install
   ```

   It publishes `config/canoe.php`, Canoe's migrations and the compiled portal assets. It also adds `App\Providers\CanoeServiceProvider`, where you customize billable behavior, and registers it in `bootstrap/providers.php`. An existing provider is never overwritten, so running the installer again is safe.

## Set up Cashier Paddle

Canoe builds on Cashier Paddle, which is set up on its own:

1. Publish Cashier's config and migrations, then migrate:

   ```bash
   php artisan vendor:publish --tag="cashier-config"
   php artisan vendor:publish --tag="cashier-migrations"
   php artisan migrate
   ```

2. Register Cashier's webhook route in one of your service providers:

   ```php
   use Laravel\Paddle\Cashier;

   Cashier::routes();
   ```

3. Put your Paddle credentials in `.env`:

   ```env
   PADDLE_SANDBOX=true
   PADDLE_API_KEY=your_sandbox_api_key_or_secret
   PADDLE_CLIENT_SIDE_TOKEN=your_sandbox_client_side_token
   PADDLE_WEBHOOK_SECRET=your_sandbox_webhook_secret
   ```

   For production, set `PADDLE_SANDBOX=false` and use your live API key, client-side token and webhook secret.

## Set up Paddle

1. **Create your plans** in the [Paddle dashboard](https://vendors.paddle.com): a product for each plan, with a recurring price for each interval you sell. Note each price's ID (`pri_…`).
2. **Add a notification destination** for `https://your-app.com/paddle/webhook`, with your webhook secret, subscribed to every event Cashier handles:
   - `customer.updated`
   - `transaction.completed`, `transaction.updated`
   - `subscription.created`, `subscription.updated`, `subscription.paused`, `subscription.canceled`

   Cashier keeps your `customers`, `subscriptions` and `transactions` tables in sync from these. Without the subscription events, a customer's subscription is never recorded.
3. **Put your price IDs** in `config/canoe.php` (see [Plans and prices](03-plans-and-prices.md)), then check them against Paddle:

   ```bash
   php artisan canoe:check-prices
   ```

4. **Run a queue worker.** When a new subscription arrives, Canoe cancels any subscription that was billing the customer before, which is a call to Paddle. It runs on the queue and is retried if Paddle fails. On the `sync` driver it runs inside the webhook, and a failure is reported but not retried. The installer warns when your queue is `sync`, and `php artisan about` shows how Canoe will settle new subscriptions, alongside its other settings.

> [!NOTE]
> Canoe sells one subscription per customer, under Cashier's `default` type, and only ever cancels another of that type. A subscription your application sells through Cashier under a type of its own, such as an add-on, is left alone, and buying one never cancels the plan.

## Make a model billable

A billable model uses the `Canoe\HasBilling` trait and implements the `Canoe\Contracts\Billable` contract:

```php
use Canoe\Contracts\Billable;
use Canoe\HasBilling;

class User extends Authenticatable implements Billable, MustVerifyEmail
{
    use HasFactory, Notifiable, HasBilling;
}
```

The trait supplies everything the contract asks for, so implementing it costs one word, and lets Canoe (and your editor and static analysis) know what a billable can do.

Its Paddle customer is created the first time it checks out, not when the model is created, so signing up never waits on Paddle or fails because Paddle can't be reached.

## Open the portal

Visit `https://your-app.com/billing`, or link to it from your application:

```blade
<a href="{{ route('canoe.portal') }}">Billing</a>
```

## Try it locally

Plan changes, cancellations and payment method updates work locally as they are. A new subscription doesn't: Paddle confirms it by webhook, and Paddle can't reach `127.0.0.1`, so the portal waits, then gives up (see [Subscribing and checkout](04-checkout.md#waiting-on-the-webhook)).

To try the whole flow, expose your app with a tunnel (ngrok, Expose, Cloudflare Tunnel) and point both `APP_URL` and Paddle's notification destination at it. Then pay with one of Paddle's [test cards](https://developer.paddle.com/concepts/payment-methods/credit-debit-card#test-payment-method), such as `4242 4242 4242 4242`.

## Tips

- **Upgrading Canoe?** Republish the portal's assets after every update: see [Keeping the assets up to date](12-customizing.md#keep-the-assets-up-to-date).
- **Not sure what's set?** `php artisan about` lists Canoe's settings.

## See also

- [The billing portal](02-the-portal.md) · [Plans and prices](03-plans-and-prices.md) · [Configuration reference](13-configuration.md)
