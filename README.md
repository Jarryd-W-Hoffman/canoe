<h1 align="center">🛶 Canoe</h1>

<p align="center">
    <strong>A ready-made subscription billing portal for Laravel, powered by Paddle Billing.</strong><br>
    Plans, checkout, trials, seats, plan changes, cancellations, invoices and payment methods,<br>
    for <code>User</code> or <code>Team</code> billables, in one <code>composer require</code>.
</p>

<p align="center">
    <a href="https://github.com/Jarryd-W-Hoffman/canoe/actions/workflows/tests.yml"><img src="https://github.com/Jarryd-W-Hoffman/canoe/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777bb4" alt="PHP 8.3+">
    <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
    <img src="https://img.shields.io/badge/Paddle-Billing-0f172a" alt="Paddle Billing">
    <img src="https://img.shields.io/badge/license-MIT-22c55e" alt="MIT license">
</p>

<p align="center">
    <img src="docs/manual/images/portal.png" alt="The Canoe billing portal for a customer on the Pro plan: the current plan with its next payment and Pause and Cancel buttons, three plan cards, the Visa card on file, and a list of invoices with an upcoming renewal." width="900">
</p>

<p align="center">
    <a href="#why-canoe">Why Canoe?</a> ·
    <a href="#features">Features</a> ·
    <a href="#user-manual">User manual</a> ·
    <a href="#quick-start">Quick start</a> ·
    <a href="#how-it-works">How it works</a> ·
    <a href="#development">Development</a> ·
    <a href="#license">License</a>
</p>

---

## Why Canoe?

- **A portal, not a toolkit.** [Cashier Paddle](https://github.com/laravel/cashier-paddle) gives you the building blocks; Canoe is the page your customers actually use. Configure your plans and point a link at `/billing`.
- **Arrives working.** The portal ships compiled. Your app needs no Node, no React and no Inertia of its own, and works the same whether its frontend is Blade, Livewire, Vue or nothing at all.
- **Honest about money.** Every screen says what will be charged and when, before the customer confirms. Trials go only to first-time customers, credit is spelled out, and a customer is never billed for two plans at once.
- **Checked against reality.** `canoe:check-prices` compares your config with what's set up in Paddle, and a sandbox suite runs the whole flow against Paddle itself every week.

## Features

> 📖 **New to Canoe?** The [user manual](docs/manual/README.md) covers every feature step by step, with diagrams and pseudocode of how each one works.

### 🛒 Subscribing
- **Plan cards** priced live by Paddle, in the customer's currency, with features, "not included" features and badges like "Save 2 months".
- **Monthly and yearly** billing, with a switch between them.
- **Paddle's overlay checkout**, in the customer's language and in light or dark to match the portal.
- **Webhook-aware:** the portal waits for Paddle to confirm a new subscription, then reloads into it. A lost webhook doesn't leave anyone waiting forever.

<p align="center">
    <img src="docs/manual/images/plans-yearly.png" alt="The plan cards on yearly billing, each with a Save 2 months badge." width="49%">
    <img src="docs/manual/images/checkout-payment.png" alt="Paddle's checkout opened from the portal, on its payment step, with a test card filled in." width="49%">
</p>

### 🎁 Trials and seats
- **Free trials for first-time customers only**, on a separate trial price, advertised only to the customers who'd get one.
- **Per-seat billing**, for every plan or just some. New customers choose seats before checkout; subscribers change them later.

<p align="center">
    <img src="docs/manual/images/plans-seats.png" alt="Choosing 3 members before subscribing: each plan card shows its price per member and the total." width="900">
</p>

### 🔁 Managing a subscription
- **Change plan or interval**, billed the way you choose: prorated now, on the next invoice, in full, or not at all.
- **Cancel** at the end of the period, immediately, or at the customer's choice.
- **Pause and resume**, when you turn pausing on.
- **Account credit**, and the renewals it pays for, said in words rather than a bare `$0.00`.

<p align="center">
    <img src="docs/manual/images/cancel-dialog.png" alt="The cancel dialog, offering At period end or Cancel now." width="49%">
    <img src="docs/manual/images/resume-dialog.png" alt="The resume dialog, warning that resuming starts and bills a new period today." width="49%">
</p>

### 💳 Payments and invoices
- **Update the payment method** through Paddle, including paying a past-due balance.
- **Invoices**, with the upcoming renewal pinned to the top and a PDF for each.
- **Failed payments** explained to the customer, with the fix one click away.

<p align="center">
    <img src="docs/manual/images/invoices.png" alt="The invoice list: an upcoming renewal, then four past invoices with View PDF links." width="900">
</p>

### 🛡️ For your app
- **`subscribed` and `subscribed.strict` middleware**, with an optional grace for past-due customers and a `402` for JSON clients.
- **`User` and `Team` billables**, each with its own plans, resolved and authorized per request.
- **`canoe:check-prices`** checks your configured prices against Paddle.
- **Replaceable:** every service and repository is bound to a contract you can rebind.

### 🎨 Making it yours
- **Your brand:** accent color, logo (with a dark-mode version), and your terms and privacy links.
- **Dark mode**, following the customer's system.
- **Translatable**: the portal and its messages are publishable language files, with plurals and locale-aware dates and money.

<p align="center">
    <img src="docs/manual/images/portal-dark.png" alt="The portal in dark mode." width="900">
</p>

## User manual

The features above are the short version. The **[user manual](docs/manual/README.md)** takes each one in turn: what it's for, a diagram of how it works, the rules in pseudocode, screenshots, and step-by-step setup.

| | | |
| --- | --- | --- |
| [Getting started](docs/manual/01-getting-started.md) | [The billing portal](docs/manual/02-the-portal.md) | [Plans and prices](docs/manual/03-plans-and-prices.md) |
| [Subscribing and checkout](docs/manual/04-checkout.md) | [Free trials](docs/manual/05-free-trials.md) | [Seats](docs/manual/06-seats.md) |
| [Changing plans](docs/manual/07-changing-plans.md) | [Cancelling, pausing and resuming](docs/manual/08-cancelling-and-pausing.md) | [Payment methods and invoices](docs/manual/09-payment-methods-and-invoices.md) |
| [Protecting routes](docs/manual/10-protecting-routes.md) | [Billables and teams](docs/manual/11-billables-and-teams.md) | [Customizing](docs/manual/12-customizing.md) |
| [Configuration reference](docs/manual/13-configuration.md) | [How it works](docs/manual/14-how-it-works.md) | |

## Quick start

**Requirements:** PHP 8.3+, Laravel 13, and a [Paddle Billing](https://www.paddle.com/billing) account (the sandbox is free).

```bash
composer require jarryd/canoe
php artisan canoe:install

# Canoe builds on Cashier Paddle
php artisan vendor:publish --tag="cashier-config"
php artisan vendor:publish --tag="cashier-migrations"
php artisan migrate
```

```php
// A service provider: Cashier's webhook route
Laravel\Paddle\Cashier::routes();

// Your billable model
class User extends Authenticatable implements Canoe\Contracts\Billable
{
    use Canoe\HasBilling;
}
```

```env
PADDLE_SANDBOX=true
PADDLE_API_KEY=...
PADDLE_CLIENT_SIDE_TOKEN=...
PADDLE_WEBHOOK_SECRET=...

CANOE_PRO_MONTHLY=pri_...
CANOE_PRO_YEARLY=pri_...
```

Then point a Paddle notification destination at `/paddle/webhook`, run `php artisan canoe:check-prices`, start a queue worker, and visit `/billing`. [Getting started](docs/manual/01-getting-started.md) walks through every step.

## How it works

```mermaid
flowchart LR
    C["Customer"] -->|"/billing"| P["Canoe portal<br/>(compiled Inertia + React)"]
    P -->|"JSON endpoints"| S["Canoe services"]
    S -->|"PaddleGateway"| PD["Paddle Billing"]
    P -->|"overlay checkout"| PD
    PD -->|"webhooks"| CA["Cashier Paddle"]
    CA --> DB[("subscriptions,<br/>transactions")]
    S --> DB
```

| Layer | What it does |
| --- | --- |
| **Portal** | One Inertia page with its own root template, bundle and middleware, used only on Canoe's routes. Slow Paddle data arrives as deferred props, so the page paints at once. |
| **Controllers and requests** | Resolve and authorize the billable, call one service, shape the response. |
| **Services** | The billing rules: who may subscribe, what a change costs, when a cancellation takes effect. |
| **Repositories** | The only code that queries Cashier's tables. |
| **`PaddleGateway`** | The only code that calls Paddle, with an optional cache for reads. |

The layering is enforced by the test suite. [How it works](docs/manual/14-how-it-works.md) in the manual goes further.

## Development

```bash
composer test         # Pest + Testbench, in-memory SQLite, every Paddle call faked
composer lint         # Pint
composer analyse      # PHPStan (Larastan) at level 8, across PHP 8.3-8.5
composer check        # all three

npm test              # Vitest + Testing Library, for the React components
npm run test:smoke    # the server-to-client seam, after `composer test`
npm run build         # compile the portal into public/vendor/canoe
npm run dev           # rebuild it on change
npm run screenshots   # retake the manual's screenshots, after `npm run build`
```

The PHP tests assert the props the portal is rendered with, since that's what the server is responsible for. What the portal does with those props (the page window on the invoice paginator, the state of a plan card's button) is covered by the component tests.

Neither sees the boundary between them, which is where this package has broken most often: a client reading the page object from somewhere the server never wrote it, a Paddle callback declared with the wrong number of parameters, an environment never set. Each left both suites green and the portal blank or inert. `npm run test:smoke` covers that boundary: the PHP suite writes a real portal render to `tests/js/__fixtures__/portal.html`, and the smoke test runs the real Inertia client and the real Paddle bootstrap against it. That's why it runs after `composer test`, and why CI gives it a job of its own.

CI also holds up what the package promises:

- the suite runs on PHP 8.4 and 8.5, against both the newest and the lowest dependency versions `composer.json` allows;
- PHP 8.3, which the test tooling can't run on, installs Canoe's runtime dependencies and loads every class (`php scripts/load-classes.php`);
- the portal bundle is rebuilt from source and must match the committed one exactly, so commit `public/vendor/canoe` whenever you change the portal.

### The manual's screenshots

`npm run screenshots` runs the `Manual` test suite, which renders the real portal for a demo customer in each state (with Paddle faked and the clock fixed), then opens each page in Chromium and saves the screenshots into `docs/manual/images`. Run `npx playwright install chromium` once first. Retake them whenever the portal's look changes, and commit the images.

### Testing against Paddle's sandbox

The suite above fakes Paddle, so it proves Canoe sends what it means to and handles what it's told, but only what the fakes were written to say. The sandbox suite asks Paddle itself:

```bash
PADDLE_SANDBOX_API_KEY=... \
CANOE_SANDBOX_PRICE=pri_... \
CANOE_SANDBOX_OTHER_PRICE=pri_... \
composer test:sandbox
```

The two prices are recurring monthly prices without a trial. Each test starts a subscription by issuing an invoice (the one way to start one without the checkout), records it through Cashier's own webhook handler, drives Canoe's services, and then checks what Paddle says happened: pricing, creating the customer, changing plan and seats, scheduling and calling off a cancellation, cancelling on the spot, and the next payment. It cancels everything it created. It skips unless all three variables are set, and the `sandbox` workflow runs it weekly and on demand.

### Before a release

Some things only a person in a browser can check. Run through these against the sandbox with the portal open:

- [ ] Subscribe with `4242 4242 4242 4242`; the portal shows the pending banner, then the plan once the webhook lands.
- [ ] Subscribe with `4000 0000 0000 0002`; Paddle declines it, the portal says so, and nothing is recorded as pending.
- [ ] Subscribe with `4000 0038 0000 0446` and complete the 3D Secure challenge.
- [ ] Update the payment method; the new card shows once the overlay closes.
- [ ] Subscribe to a plan with a trial price as a new customer (trial offered), cancel immediately, and subscribe again (no trial offered).
- [ ] Subscribe with `4000 0027 6000 3184`, which pays once and declines after, then change plan so the change is charged at once. The charge fails: the portal should say the plan couldn't be changed, or, if Paddle applies the change anyway, show the subscription as past due.
- [ ] Past due: with a subscription Paddle reports as `past_due`, the portal shows the past-due notice and lets the customer update their card, and cancelling either works or explains why it can't. Paddle's docs say a past-due subscription can't be changed without saying whether that includes cancelling, so record what it does.

Webhooks need a public URL, so for the steps that wait on one, expose the app with a tunnel and point Paddle's notification destination at it.

### Contributing

Pull requests are welcome: see [CONTRIBUTING.md](.github/CONTRIBUTING.md). Each change comes with tests, and `composer check` and `npm test` should pass before you open a PR.

## License

Canoe is open-source software licensed under the [MIT license](LICENSE.md).
