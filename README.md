# BillKit

A self-contained subscription billing portal for Laravel, powered by
[Paddle Billing](https://paddle.com) through
[Laravel Cashier Paddle](https://github.com/laravel/cashier-paddle).

BillKit gives your application a ready-made billing portal (Inertia + React +
Tailwind) with plan cards, billing cycles, per-seat billing, trials, invoices,
and payment method updates — for `User` **or** `Team` billables.

The portal is a self-contained Inertia 3 application: it ships its own root
template, its own compiled bundle and its own Inertia middleware, applied only
to BillKit's own routes. Your application does not need to use Inertia, and if
it already does, BillKit leaves its root view, shared props and middleware
alone.

## Features

- Self-contained billing portal rendered as an Inertia + React + Tailwind app.
- Monthly / yearly plans with configurable "Save X%" incentives.
- Disabled features (`--`-prefixed) rendered as unavailable in the portal.
- Per-seat billing (`charge_per_seat`, or `per_seat` on a single plan) with
  seat quantity controls, including for a new subscriber at checkout.
- Free trials for first-time customers only, configured as a separate trial
  price in Paddle and advertised on the plan cards to the customers who would
  get one.
- Subscription checkout via `Paddle.Checkout.open()` plus a pending-checkout
  sync flow driven by Paddle webhooks.
- Plan changes with configurable proration behavior.
- Cancel at the end of the period, immediately, or at the customer's choice.
- Pause and resume subscriptions, when you turn pausing on.
- Payment method updates through `Paddle.Checkout.open({ transactionId })`.
- Invoice download (redirect to the Paddle invoice PDF).
- The customer's account credit, and the renewals it pays for.
- `subscribed` and `subscribed.strict` middleware for protecting routes, with
  a configurable grace for past-due customers.
- `billkit:check-prices` to check the configured prices against Paddle.
- `User` and `Team` billables with per-type plans.
- Translatable, with the portal and its messages in publishable language files.
- Follows the customer's system into dark mode.
- Unit + feature tests via Pest and Testbench, and a suite that runs against
  Paddle's sandbox.

## Requirements

- PHP ^8.3 (the test suite itself needs 8.4, as Pest 5 does; the package runs
  on 8.3 and static analysis is run against the whole range)
- Laravel ^13
- Laravel Cashier Paddle (`laravel/cashier-paddle`) with a Paddle Billing account

BillKit pulls in `inertiajs/inertia-laravel` and registers Inertia itself, so
the package works whether or not the host application uses Inertia and whether
or not it has package discovery enabled.

## Installation

```bash
composer require jarryd/bill-kit
```

Then run the installer:

```bash
php artisan billkit:install
```

The installer publishes the configuration, the BillKit migrations and the
compiled portal assets. It also adds an `App\Providers\BillKitServiceProvider`,
where you customize billable behavior, and registers it in
`bootstrap/providers.php` for you. An existing provider is never overwritten,
so running the installer again is safe.

### Configure Cashier Paddle

BillKit builds on Cashier Paddle, which you must configure separately:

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
2. Add a notification destination for `https://your-app.com/paddle/webhook`
   with your webhook secret, subscribed to every event Cashier handles:
   `customer.updated`, `transaction.completed`, `transaction.updated`,
   `subscription.created`, `subscription.updated`, `subscription.paused` and
   `subscription.canceled`. Cashier keeps your local `customers`,
   `subscriptions` and `transactions` tables in sync from these; without the
   subscription events a customer's subscription is never recorded.
3. Put your Price IDs in `config/billkit.php`, then run
   `php artisan billkit:check-prices` to check them against Paddle (see
   [Checking your prices](#checking-your-prices)).
4. Run a queue worker. When a new subscription arrives, BillKit cancels any
   subscription that was billing the customer before, which is a call to
   Paddle. It runs on the queue and is retried if Paddle fails; on the `sync`
   driver it runs inside the webhook and a failure is reported but not retried.
   The installer warns when your queue is `sync`, and `php artisan about` shows
   how BillKit will settle new subscriptions, alongside its other settings.

   BillKit sells one subscription per customer, under Cashier's `default`
   type, and only ever cancels another of that type. A subscription your
   application sells through Cashier under a type of its own, such as an
   add-on, is left alone, and buying one never cancels the plan.

## Configuration

```php
// config/billkit.php

'path' => env('BILLKIT_PATH', 'billing'),
'middleware' => ['web', 'auth'],
'prorates' => env('BILLKIT_PRORATES', 'prorated_immediately'),

'cache' => [
    'store' => env('BILLKIT_CACHE_STORE'),
    'ttl' => (int) env('BILLKIT_CACHE_TTL', 0),
],

'pending_checkout_ttl' => (int) env('BILLKIT_PENDING_CHECKOUT_TTL', 600),

'cancellation' => env('BILLKIT_CANCELLATION', 'end_of_period'),

// "app" follows the application's locale; a Paddle locale code such as
// "de" always uses that one; null lets Paddle follow the customer's browser.
'checkout_locale' => env('BILLKIT_CHECKOUT_LOCALE', 'app'),

'brand' => [
    'color' => env('BILLKIT_BRAND_COLOR', '#10b981'),
    'logo' => env('BILLKIT_BRAND_LOGO'),
    // Shown instead of the logo in dark mode.
    'logo_dark' => env('BILLKIT_BRAND_LOGO_DARK'),
    // "both", "logo" or "name": what the portal header shows.
    'display' => env('BILLKIT_BRAND_DISPLAY', 'both'),
],

'dashboard_url' => env('BILLKIT_DASHBOARD_URL', '/dashboard'),
'terms_url' => env('BILLKIT_TERMS_URL'),
'privacy_url' => env('BILLKIT_PRIVACY_URL'),
```

The portal header shows your logo beside your application's name by default.
Set `BILLKIT_BRAND_DISPLAY` to `logo` to show the logo alone — it keeps its
proportions, so a wide wordmark works — or to `name` to show the name alone.
Without a logo the name is shown whatever the setting says.

The portal follows the customer's system appearance, light or dark, and opens
Paddle's checkout to match. A logo drawn for a light background can vanish on
the dark header, so set `BILLKIT_BRAND_LOGO_DARK` to a version for dark
backgrounds and the portal shows it in dark mode instead. Check that your brand
color reads on both too: it colors links and buttons against dark surfaces as
well as white ones.

### Authorizing access

The `authorize` callback decides whether the acting user may reach a given
billable. Without one, a request may only reach the billable its own
`resolver` returns — so `/billing/user/123` is refused unless the resolver
would have returned user 123 anyway. Configure `authorize` whenever the
portal can be scoped to a billable the resolver does not pick, such as a team
named in the URL.

### Billables

The `billables` section is plain data, so `php artisan config:cache` keeps
working. Anything needing a closure is registered in a service provider
instead.

```php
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
                'monthly_id' => env('BILLKIT_PRO_MONTHLY'),
                'yearly_id' => env('BILLKIT_PRO_YEARLY'),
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

Billing a `User` needs nothing beyond `model` and `plans`: the billable is
resolved as the authenticated user, and a request may only reach the billable
its own resolver returns.

Plan keys:

| Key                   | Description                                                            |
| --------------------- | ---------------------------------------------------------------------- |
| `name`                | The plan display name.                                                 |
| `short_description`   | Optional one-line description shown on the plan card.                  |
| `monthly_id` / `yearly_id` | The Paddle Price IDs for each billing cycle. Only configure one to offer a single interval. These prices must not carry a trial. |
| `monthly_trial_id` / `yearly_trial_id` | Optional Paddle Price IDs, identical to the regular ones but with a trial period, sold only to customers who have never subscribed. See [Free trials](#free-trials). |
| `features`            | Feature bullets. Prefix with `--` to render it as an unavailable feature. |
| `monthly_incentive`   | Optional incentive text for the monthly interval (e.g. "Save 2 months"). |
| `yearly_incentive`    | Optional incentive text for the yearly interval (e.g. "Save 2 months"). |
| `options`             | Arbitrary per-plan options accessible via `$offering->options()`.      |
| `archived`            | Hide the plan from new subscriptions while keeping existing subs active. |
| `per_seat`            | Optional. `true` or `false` bills this plan per seat, or not, whatever the billable's `charge_per_seat` says. Unset, the plan follows the billable. |

### Free trials

Paddle attaches a trial period to a price, not to a customer, and grants it to
anyone who checks out on that price. A trial on your regular price would
therefore be given again to every customer who cancels and subscribes afresh.

So a trial lives on a price of its own. For each interval you want to offer a
trial on, create a second price in Paddle — the same product, amount and
billing cycle, plus the trial period — and configure it alongside the regular
one:

```php
[
    'name' => 'Starter',
    'monthly_id' => env('BILLKIT_STARTER_MONTHLY'),             // no trial
    'monthly_trial_id' => env('BILLKIT_STARTER_MONTHLY_TRIAL'), // 14-day trial
    'yearly_id' => env('BILLKIT_STARTER_YEARLY'),
],
```

To stop offering trials to a billable altogether, set `allow_trials` to
`false` on it. Every customer is then sold the regular price and no plan card
advertises a trial, without having to remove the trial prices from each plan:

```php
'billables' => [
    'user' => [
        'model' => App\Models\User::class,
        'allow_trials' => false,
        'plans' => [/* ... */],
    ],
],
```

If you published `config/billkit.php` before trial prices existed, add the
`*_trial_id` keys to your copy yourself: publishing copies the file once, and
later package updates do not change it.

BillKit sells the trial price only to a billable that has never held one of
its plans, and the regular price to everyone else — including a customer who
ended a trial early, or who once paid for a plan that had no trial. The plan
cards show the trial only to customers who would get it. A subscription your
application sells through Cashier under a type of its own, such as an add-on,
does not count against the trial.

A subscription that started on the trial price stays on it after the trial
ends, billing the regular amount, and changing its seat count keeps it there.
Moving to another plan always uses that plan's regular price.

Two things this does not cover:

- **Remove any trial from your regular prices.** BillKit cannot stop Paddle
  granting a trial that a price carries, so a returning customer checking out
  on a regular price with a trial would still get it. The plan cards will
  show it, which is how you will notice.
- **A new account is a new customer.** Eligibility is per billable, so someone
  who signs up again with another email address gets another trial. Guarding
  against that means identifying the person — by verified email, payment
  method or otherwise — which is your application's call.

## Usage

### Add the Billable trait

A billable model uses the `BillKit\HasBilling` trait and declares that it
implements the `BillKit\Contracts\Billable` contract:

```php
use BillKit\Contracts\Billable;
use BillKit\HasBilling;

class User extends Authenticatable implements Billable
{
    use HasBilling;
}
```

The trait supplies everything the contract requires, so implementing it costs
one word and lets BillKit — and your editor and static analysis — know what a
billable can do. Its Paddle customer is created the first time it checks
out, not when the model is created, so signing up never waits on Paddle or
fails because Paddle is unreachable.

`implements` takes a list, so the contract sits alongside anything else your
model already declares:

```php
class User extends Authenticatable implements Billable, MustVerifyEmail
{
    use HasFactory, Notifiable, HasBilling;
}
```

### Access the billing portal

Visit `https://your-app.com/billing`. From your application, link to it with:

```blade
<a href="{{ route('billkit.portal') }}">Billing</a>
```

### Guard routes with the `subscribed` middleware

```php
use Illuminate\Support\Facades\Route;

Route::middleware(['subscribed'])->group(function () {
    // Only reachable while subscribed...
});
```

A billable that is not subscribed is redirected to its own billing portal
with a message saying why, or, for a JSON request, answered with
`402 Payment Required` and a `reason` of `not_subscribed`.

#### When a payment fails

When a renewal payment fails, the subscription is past due. Paddle retries the
payment for a while, then cancels or pauses the subscription, as your Paddle
payment recovery settings say. By default a past-due customer is sent to
billing to update their payment method, where the portal shows them why and
offers the update. A JSON request gets a `402` with a `reason` of `past_due`.

Turning customers away on the first failed payment is strict: most failures
are an expired card or a cautious bank, and the retries recover them. To let
past-due customers keep using the application while Paddle retries, set
`BILLKIT_PAST_DUE_ACCESS=true`, and guard what should still wait for payment
with `subscribed.strict`, which turns a past-due customer away either way:

```php
Route::middleware(['subscribed'])->group(function () {
    // Kept while Paddle retries a failed payment, if you allow it...
});

Route::middleware(['subscribed.strict'])->group(function () {
    // Only while payments are up to date...
});
```

To tell a past-due customer anywhere else in your application, for a banner
say, ask the billable: `$request->user()->isPastDue()`.

BillKit decides about past-due customers itself, so Cashier's
`Cashier::keepPastDueSubscriptionsActive()` does not change what these
middleware do.

If you bill more than one type of model, name the one a route depends on so
the middleware checks its subscription rather than the first configured
billable:

```php
Route::middleware(['subscribed:team'])->group(function () {
    // Only reachable while the resolved team is subscribed...
});
```

`subscribed.strict:team` does the same for the strict form.

### Protecting routes for Team billing

For a `Team` billable, the resolver and authorize callbacks let you resolve the
team from the request and verify the acting user has access. They are closures,
so they live in `App\Providers\BillKitServiceProvider` rather than in the
config file:

```php
// config/billkit.php — the data
'team' => [
    'model' => App\Models\Team::class,
    'charge_per_seat' => true,
    'seat_name' => 'member',
    'plans' => [/* ... */],
],
```

```php
// App\Providers\BillKitServiceProvider — the behaviour
use BillKit\Contracts\Billable;

BillKit::billable(Team::class)
    ->resolveUsing(fn (Request $request) =>
        $request->user()?->currentTeam ?? $request->route('team'))
    ->authorizeUsing(fn (Request $request, Billable $team) =>
        $request->user()?->ownsTeam($team) || $request->user()?->belongsToTeam($team));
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

A subscription may have up to `max_seats` seats, 100 by default. Paddle caps
the quantity of each price at 100 too, unless the price is configured to
allow more, so raise the limit on your Paddle prices when you raise it here.

Without `charge_per_seat`, every subscription is for one: BillKit refuses a
request for more seats, and opens the checkout for a quantity of one.

A plan can decide for itself with `per_seat`, so one billable can sell a flat
plan beside per-seat ones — a Starter plan for one, say, and a Team plan per
member:

```php
'charge_per_seat' => false,
'plans' => [
    ['name' => 'Starter', 'monthly_id' => env('BILLKIT_STARTER_MONTHLY')],
    ['name' => 'Team', 'monthly_id' => env('BILLKIT_TEAM_MONTHLY'), 'per_seat' => true],
],
```

The portal prices each card by its own plan, offers the seat picker when any
plan is per seat, and checks a flat plan out for one.

Paddle's checkout, though, shows a quantity control the customer can change,
and Paddle offers no checkout setting to hide it. What locks it is the price:
give each price a minimum and maximum quantity in Paddle, and the checkout
will not let the customer go outside them. For a billable not billed per
seat, set both to `1` and the quantity cannot be changed at all; for one
that is, set the minimum to `1` and the maximum to your `max_seats`.

### Customizing plan eligibility

In `App\Providers\BillKitServiceProvider`:

```php
use BillKit\BillKit;

BillKit::billable(App\Models\User::class)
    ->checkPlanEligibility(function (Billable $billable, PlanOffering $offering) {
        // Throw a ValidationException to prevent the switch.
    });
```

A `PlanOffering` is a plan paired with one billing interval — the unit a
customer actually subscribes to. It exposes `name()`, `interval`, `priceId`,
`features()`, `incentive()` and `options()`.

### Why the portal ships compiled

BillKit distributes `public/vendor/billkit/billkit.js` and `billkit.css`
already built. Installing the package and running `billkit:install` is enough
to serve the portal — the host needs no Node, no Vite, no React and no Inertia
client setup of its own, and BillKit works the same in an application whose
frontend is Blade, Livewire, Vue or nothing at all.

The alternative — publishing the raw components for the host's build to
compile — would make the package depend on the host having React, the Inertia
client, Tailwind and a page resolver already wired up. That is the right model
for a scaffolding package like Breeze, which copies itself into your
application and stops being a dependency. It is the wrong one here, where the
point is that the portal arrives working.

If you would rather build it yourself, the source is published separately and
nothing stops you:

```bash
php artisan vendor:publish --tag="billkit-source"
```

That drops the components into `resources/js/vendor/billkit`, and you take on
resolving and compiling them. They are written in TypeScript (`.ts` and
`.tsx`), which Vite and esbuild compile without further setup; the props the
server sends are typed in `types/portal.ts`. Note this is a fork: later package updates will
not reach the published copies.

### Keeping the portal assets up to date

The compiled bundle is copied into your `public` directory, so updating the
package does not update the copy your application serves. Republish it after
every update:

```bash
php artisan vendor:publish --tag="billkit-assets" --force
```

To make that automatic, add it to the `post-update-cmd` scripts in your
application's `composer.json`:

```json
"post-update-cmd": [
    "@php artisan vendor:publish --tag=billkit-assets --force"
]
```

The asset URLs carry a hash of the bundle, so browsers and CDNs fetch the new
files as soon as they are published.

### Translating the portal

BillKit speaks your application's language. Everything the portal says is a
Laravel package translation under `billkit::`, in two files:

- `lang/en/portal.php`: the portal itself, sent with the page;
- `lang/en/messages.php`: what the server says, such as why a request
  failed, why the `subscribed` middleware turned a customer away, and how
  their payment method is described.

Publish them to translate them or change the wording:

```bash
php artisan vendor:publish --tag="billkit-lang"
```

They land in `lang/vendor/billkit`. Add a directory beside `en` for each
language, such as `lang/vendor/billkit/de/portal.php`, and the portal speaks it
whenever that is the application's locale. A translation only needs the lines
it changes: any it leaves out are said in the fallback locale, then English.

Lines use Laravel's `:name` placeholders. A line that depends on a count gives
its forms separated by `|`, one for each plural category the language has, in
the order `zero`, `one`, `two`, `few`, `many`, `other`; English has `one` and
`other`. Dates, amounts and lists are formatted for the application's locale.

The seat name comes from the billable's `seat_name`, and its plural from
Laravel's pluralizer, so set `seat_name` in your application's language. Plan
names, descriptions, features and incentives are your own configuration, and
are shown as you write them.

Paddle's checkout opens in the application's language too, as far as Paddle
has it: `de_DE` opens it in German, `pt_BR` in Brazilian Portuguese and `zh_CN`
in Simplified Chinese. Paddle's checkout comes in fewer languages than the
portal can be translated into, and for one it lacks, the checkout opens in your
fallback locale's language instead. Set `BILLKIT_CHECKOUT_LOCALE` to one of
Paddle's codes to always use that language, or to `null` to let Paddle follow
the customer's browser. A `config/billkit.php` published before this setting
followed the app says `'en'`: change it to `'app'` to follow your locale.

### Customizing the portal

The root template can be published and edited — it is where Paddle.js is
initialized and where the bundle is loaded:

```bash
php artisan vendor:publish --tag="billkit-views"
```

The published template lives at `resources/views/vendor/billkit/app.blade.php`.
A published copy does not change when BillKit does, so compare it with the
package's template after upgrading: the `<body>` classes, for one, carry the
dark mode background.

To change the portal itself, edit the React components under `resources/js`
and rebuild:

```bash
npm ci
npm run typecheck
npm run build
```

The portal is written in TypeScript. esbuild strips the types as it bundles
without checking them, so `npm run typecheck` is what checks them.

This compiles the Tailwind CSS and the React bundle into
`public/vendor/billkit/` and requires Node. `npm run dev` rebuilds on change.
`npm ci` installs exactly the versions in `package-lock.json`, so the bundle
you build is the one anyone else would build from the same source.

### How the frontend is wired

The portal page is the only Inertia response. `PortalController@show` returns
`inertia('Portal', ...)` behind `HandleBillKitInertiaRequests`, which sets
BillKit's own root view and asset version for that route alone.

Everything else answers with JSON, because the frontend needs the payload
rather than a new page — the checkout configuration handed to
`Paddle.Checkout.open()`, and the status the page polls while a webhook is in
flight. Those are called with `fetch` from React; plan changes and
cancelations finish with `router.reload()`, and paging the invoice table is an
Inertia partial visit that replaces only the `invoices` prop.

### Caching Paddle's answers

Rendering the portal costs several calls to the Paddle API. Set
`BILLKIT_CACHE_TTL` to a number of seconds to cache the answers that tolerate
being slightly stale — plan pricing, the next scheduled payment and the
upcoming invoice. Payment methods are never cached, so a customer always sees
the method they just added. A TTL of `0`, the default, disables caching.

A cached next payment or upcoming invoice stops being used the moment the
subscription changes — a new plan or seat count, a cancellation, a resume or
a pause, whether made in the portal or arriving by webhook — so the TTL only
bounds how stale an answer can get while nothing about the subscription moves.

### Rate limiting

Every change a customer makes in the portal is a call to Paddle, and each
payment method update creates a Paddle transaction, so the portal's endpoints
are throttled per customer (per IP for a guest):

| Limiter          | Limit             | Endpoints                                                                 |
| ---------------- | ----------------- | ------------------------------------------------------------------------- |
| `billkit`        | 10 per minute     | subscribe, change plan, cancel, resume, payment method, pending checkout, invoice download |
| `billkit-status` | 60 per minute     | the status endpoint the portal polls while it waits on a webhook          |

To change either, define a limiter with the same name in one of your own
service providers. BillKit only defines its own when you have not:

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('billkit', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
```

### Cancellation

`cancellation` decides what the portal offers when a customer cancels:

| Value | Behaviour |
| --- | --- |
| `end_of_period` | The subscription runs until the period they paid for ends. The default. |
| `immediately` | The subscription and their access end as soon as they confirm. |
| `customer_choice` | The portal asks which they want. |

The policy is enforced on the server, so a request for an option the
policy does not offer is rejected rather than merely hidden in the portal.

Cancelling at the end of the period needs a period left to run, so it is
refused for a subscription that is already scheduled to cancel or is paused.
Cancelling immediately applies to any subscription the customer still holds,
which is what makes it a way out of both of those.

Whether Paddle refunds any of the unused period is decided by your Paddle
account, not by BillKit.

### Pausing

A customer can pause instead of cancel, if you offer it:

```dotenv
BILLKIT_PAUSING=end_of_period   # or immediately; off by default
```

With `end_of_period` the subscription keeps running until the period the
customer paid for ends, then pauses; the portal says when, and the customer
can call it off until then. With `immediately` it pauses on the spot. A paused
subscription is not billed, and the customer resumes it from the portal.

Only a running subscription can pause. One whose payment failed, one set to
cancel, and one already paused or set to pause are refused, each with a
message saying what to do instead.

What Paddle does on the way back shapes which to choose. Resuming a paused
subscription starts a new billing period that day and bills it straight away,
and the portal asks the customer to confirm that before it charges them. So
pausing `immediately` gives up whatever is left of the period already paid
for — Paddle credits nothing for it — and the portal says so before the
customer pauses. `end_of_period` gives up nothing.

The `subscribed` middleware treats a paused customer as not paying, and sends
them to billing with a `reason` of `paused`.

### Proration

`prorates` accepts any case of `BillKit\Enums\ProrationBehavior`:
`prorated_immediately` (the default), `prorated_next_billing_period`,
`full_immediately`, `full_next_billing_period` and `do_not_bill`.

### Checking your prices

BillKit relies on each Paddle price being set up the way your configuration
says, and Paddle is where it is set up, by hand, out of BillKit's sight. This
reads every configured price and says where the two disagree:

```bash
php artisan billkit:check-prices
```

```
 ERROR user › Starter › monthly_id (pri_01kd…) carries a 7-day trial, so every
       customer gets one, returning customers included. Remove it, and put
       the trial on a separate price as monthly_trial_id.
 WARN  user › Pro › monthly_id (pri_01m2…) lets the customer change the quantity
       at checkout, up to 999999, though the plan is not billed per seat.
       Set its maximum quantity to 1 in Paddle.

Checked 6 prices: 1 error, 1 warning.
```

Errors are prices that would bill customers wrongly or not at all:

- a price that is missing, archived, or one-time rather than recurring;
- a `monthly_id` that does not bill monthly, or a `yearly_id` that does not
  bill yearly;
- a regular price with a trial period, or a `*_trial_id` price without one;
- a per-seat plan's price that allows fewer seats than `max_seats`.

Warnings are prices that work but allow what the configuration does not mean:
a flat plan's price that lets the customer change the quantity at checkout, a
per-seat price that will not sell a single seat, or a trial price that costs
something other than its regular price.

It only reads from Paddle, so it is safe to run anywhere. It exits with a
failure on any error — add `--strict` to fail on warnings too — so it can
guard a deploy or a CI job run against your sandbox.

### Account credit

When a customer moves to a cheaper plan partway through a period and the
change is prorated, Paddle does not refund the difference: it keeps it as
credit on the customer, in that currency. Paddle spends that credit on their
renewals and plan changes before charging their card — though not on a new
checkout — and it stays with the customer if they cancel.

The portal shows the credit a customer has, and when a renewal is paid from
it, says so: "Your $69.00 renewal is covered by your account credit." rather
than a bare `$0.00`. Credit is read fresh from Paddle each time, never cached.

A large downgrade early in a yearly plan can leave a customer with credit
that only renewals will use up. If you would rather not create credit, bill
plan changes with `prorated_next_billing_period` or `do_not_bill`. Refunding
credit as money is done in Paddle.

### Waiting on a checkout

A completed checkout does not mean the subscription exists: Paddle confirms
it by webhook. The portal records the checkout, shows it as pending and polls
until the backend has seen it.

A webhook that never arrives would leave a customer watching that spinner on
every page load forever, so the wait expires after
`BILLKIT_PENDING_CHECKOUT_TTL` seconds (ten minutes by default) and the portal
falls back to the subscription state it can actually see. Set it to `0` to
wait indefinitely.

> **Local development:** Paddle cannot reach `127.0.0.1`, so subscription
> webhooks never arrive and a subscribe will always expire rather than
> complete. Expose your application with a tunnel — ngrok, Expose, Cloudflare
> Tunnel — and point both `APP_URL` and the Paddle webhook destination at it
> to exercise the full flow. Plan changes, cancellations and payment method
> updates do not depend on webhooks and work locally as they are.

## How it works

1. The portal page is server-rendered with the current state:
   - plans + pricing previews (via `previewPrices`), the one Paddle call the
     first render makes
   - the billable's subscription state and trial
   - the Paddle.js initialization (`environment` + `client_side_token`)
   - the URLs of the endpoints below, scoped to the billable being shown
     (`/billing/{type}/{id}/...`), so a team's portal acts on the team

   Everything else the portal needs from Paddle is an Inertia deferred prop,
   so the page paints without waiting on it. The client then loads four
   groups in parallel, showing a placeholder for each until it arrives:
   the last and next payment, the payment method, the paginated invoices
   (the upcoming invoice pinned to the top counts as the first item on
   page 1), and the account credit.
2. Subscribing or changing plans calls a JSON endpoint that returns a
   `Paddle.Checkout.open(...)` configuration for an overlay checkout.
3. On checkout completion, the frontend records the returned `checkout_id`
   via `POST /billing/{type}/{id}/pending-checkout` and polls
   `GET /billing/{type}/{id}/status`. Each endpoint is also available
   unscoped (`/billing/status`, etc.), acting on the default billable.
4. When Paddle delivers the subscription webhook, Cashier creates the local
   subscription and the page reloads into the subscribed state. A queued
   listener then clears the pending checkout id and cancels any other
   `default` subscription still billing the customer, retrying if Paddle
   fails. Subscriptions of any other type are not BillKit's and are ignored.
5. The portal reads the payment method from the subscription's most recent
   completed transaction that actually took a payment: the original checkout,
   a renewal, or a payment method change once one is made. Paddle exposes none
   of these through the customer's saved payment methods — that list stays
   empty for a customer who has only ever subscribed — so it is a last resort
   rather than the source.
6. Past-due subscriptions can update their payment method from the portal to
   retry a failed payment; the update checkout collects the past-due balance
   alongside the new method.

## Architecture

| Namespace | Responsibility |
| --- | --- |
| `BillKit\Http\Controllers` | Five controllers grouped by resource: subscriptions, payment methods, pending checkouts, the portal and invoices. |
| `BillKit\Http\Requests` | `BillableRequest` resolves and authorizes the billable a request acts on; the plan, cancellation and pending checkout requests extend it. |
| `BillKit\Services` | `SubscriptionService`, `CheckoutService`, `PaymentMethodService`, `InvoiceService`, `PortalService` and `BillableResolver`. |
| `BillKit\Contracts` | The interfaces everything else is written against: `Billable`, plus the service and repository contracts. |
| `BillKit\Repositories` | Data access. Eloquent implementations of the billable, customer, subscription and transaction repositories. |
| `BillKit\Plans` | `Plan` describes a product; `PlanOffering` pairs it with one interval and is what a customer subscribes to. `PlanInventory` holds the plans a billable may buy. |
| `BillKit\Enums` | `BillingInterval`, `PortalState`, `SubscriptionStatus`, `ProrationBehavior`, and the cancellation and pause settings: `CancellationPolicy`, `CancellationTiming` and `PausePolicy`. |
| `BillKit\Portal` | Presentation for what the portal renders: `PaymentMethod`, `UpcomingInvoice`, `PricePreviews`, `OfferingPresenter`, `InvoicePresenter`. |
| `BillKit\Paddle` | `PaddleGateway` is the single seam through which BillKit reaches Paddle, for reads and writes alike, with a caching decorator for the reads. |
| `BillKit\Billables` | `BillableRegistry` holds the configured billable types and the configuration for each. |
| `BillKit\Exceptions` | `BillingException` renders an expected billing failure as a message the portal shows: 409 for a subscription in the wrong state, 422 for an option that is not offered, 502 when Paddle fails. |

The dependency direction is one way:

```
controller  ->  service  ->  repository
 (HTTP)      (orchestration)  (persistence)
```

Controllers read the request, call exactly one service, and shape the response.
They never inject a repository or touch a model. Which billable a request acts
on is the request's job: `BillableRequest` resolves it and authorizes access in
`authorize()`, so every endpoint is checked before its controller runs.

Services hold the business rules and coordinate repositories and the Paddle
gateway. They read the state of Cashier's models — whether a subscription is
on a grace period, say — but every call to Paddle's API goes through
`PaddleGateway`. Repositories are the only place that builds a query, and never
call Paddle. `tests/Unit/LayeringTest.php` pins all of this, so a controller
that reaches past the service layer, or a service that calls Paddle directly,
fails the suite.

### Replacing a service or repository

Every service and repository is bound to its contract in BillKit's service
provider, so an application can rebind any of them from its own provider:

```php
use BillKit\Contracts\Services\CheckoutService;

$this->app->singleton(CheckoutService::class, App\Billing\OurCheckoutService::class);
```

That is the supported way to change how a checkout session is built, how
subscriptions are swapped, or where billing records are read from.

## Development

```bash
composer test      # Pest + Testbench, in-memory SQLite, all Paddle calls faked
composer lint      # Pint
composer analyse   # PHPStan (Larastan) at level 8, across PHP 8.3-8.5
composer check     # all three

npm test           # Vitest + Testing Library, for the React components
npm run test:smoke # the server-to-client seam, after `composer test`
npm run build      # compile the portal bundle into public/vendor/billkit
npm run dev        # rebuild the bundle on change
```

The PHP tests assert the props the portal is rendered with, since that is what
the server is responsible for. What the portal does with those props — the
page window on the invoice paginator, the state of a plan card's button — is
covered by the component tests.

Neither sees the boundary between them, which is where this package has broken
most often: a client reading the page object from somewhere the server never
wrote it, a Paddle callback declared with the wrong number of parameters, an
environment never set. Each left both suites green and the portal blank or
inert.

`npm run test:smoke` covers that boundary. The PHP suite writes a real portal
render to `tests/js/__fixtures__/portal.html`, and the smoke test runs the real
Inertia client and the real Paddle bootstrap against it — so it has to run
after `composer test`, which is why CI gives it its own job.

CI also holds up what the package promises:

- the suite runs on PHP 8.4 and 8.5, against both the newest and the lowest
  dependency versions `composer.json` allows;
- PHP 8.3, which the test tooling cannot run on, installs BillKit's runtime
  dependencies and loads every class (`php scripts/load-classes.php`);
- the portal bundle is rebuilt from source and must match the committed one
  exactly, so commit `public/vendor/billkit` whenever you change the portal.

### Testing against Paddle's sandbox

The suite above fakes Paddle, so it proves BillKit sends what it means to and
handles what it is told, but only what the fakes were written to say. The
sandbox suite asks Paddle itself:

```bash
PADDLE_SANDBOX_API_KEY=... \
BILLKIT_SANDBOX_PRICE=pri_... \
BILLKIT_SANDBOX_OTHER_PRICE=pri_... \
composer test:sandbox
```

The two prices are recurring monthly prices without a trial. Each test starts
a subscription by issuing an invoice — the one way to start one without the
checkout — records it through Cashier's own webhook handler, drives BillKit's
services, and then checks what Paddle says happened: pricing, creating the
customer, changing plan and seats, scheduling and calling off a cancellation,
canceling on the spot, and the next payment. It cancels everything it created.
It skips unless all three variables are set, and the `sandbox` workflow runs
it weekly and on demand.

Some things only a person in a browser can check. Before a release, run
through these against the sandbox with the portal open:

- [ ] Subscribe with `4242 4242 4242 4242`; the portal shows the pending
      banner, then the plan once the webhook lands.
- [ ] Subscribe with `4000 0000 0000 0002`; Paddle declines it, the portal says
      so, and nothing is recorded as pending.
- [ ] Subscribe with `4000 0038 0000 0446` and complete the 3D Secure
      challenge.
- [ ] Update the payment method; the new card shows once the overlay closes.
- [ ] Subscribe to a plan with a trial price as a new customer (trial offered),
      cancel immediately, and subscribe again (no trial offered).
- [ ] Subscribe with `4000 0027 6000 3184`, which pays once and declines
      after, then change plan so the change is charged at once. The charge
      fails: the portal should say the plan could not be changed, or, if Paddle
      applies the change anyway, show the subscription as past due.
- [ ] Past due: with a subscription Paddle reports as `past_due`, the portal
      shows the past-due banner and lets the customer update their card, and
      cancelling either works or explains why it cannot. Paddle's docs say a
      past-due subscription cannot be changed without saying whether that
      includes canceling, so record what it does.

Webhooks need a public URL, so for the steps that wait on one, expose the app
with a tunnel and point Paddle's notification destination at it.

[paddle-dashboard]: https://vendor.paddle.com