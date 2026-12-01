# How it works

What happens behind the portal: how a page is drawn, how a change reaches Paddle, and how the code is laid out, so you know where to look and what you can replace.

## The layers

```mermaid
flowchart TD
    subgraph HTTP
        RQ["Form requests<br/>BillableRequest: resolve + authorize"]
        CT["Controllers<br/>Portal, Subscription, PaymentMethod,<br/>PendingCheckout, Invoice"]
    end
    subgraph Rules
        SV["Services<br/>Subscription, Checkout, PaymentMethod,<br/>Invoice, Portal, Catalog"]
    end
    subgraph Data
        RP["Repositories<br/>Billable, Customer,<br/>Subscription, Transaction"]
        DB[("Cashier's tables")]
    end
    PG["PaddleGateway<br/>(+ caching decorator)"]
    PD["Paddle API"]

    RQ --> CT --> SV
    SV --> RP --> DB
    SV --> PG --> PD
```

The dependency direction is one way:

```text
controller  ->  service  ->  repository
 (HTTP)      (the rules)     (the database)
                    \
                     ->  PaddleGateway  ->  Paddle
```

- **Controllers** read the request, call exactly one service, and shape the response. They never inject a repository or touch a model.
- **Which billable** a request acts on is the request's job: `BillableRequest` resolves it and authorizes access in `authorize()`, so every endpoint is checked before its controller runs (see [Billables and teams](11-billables-and-teams.md#which-billable-a-request-acts-on)).
- **Services** hold the business rules and coordinate repositories and Paddle. They read the state of Cashier's models (whether a subscription is on a grace period, say), but every call to Paddle's API goes through `PaddleGateway`.
- **Repositories** are the only place that builds a query, and never call Paddle.

`tests/Unit/LayeringTest.php` pins all of this, so a controller that reaches past the service layer, or a service that calls Paddle directly, fails the suite.

| Namespace | What's in it |
| --- | --- |
| `Canoe\Http\Controllers` | Five controllers, by resource: subscriptions, payment methods, pending checkouts, the portal and invoices. |
| `Canoe\Http\Requests` | `BillableRequest` resolves and authorizes the billable; the plan, cancellation and pending checkout requests extend it. |
| `Canoe\Services` | `SubscriptionService`, `CheckoutService`, `PaymentMethodService`, `InvoiceService`, `PortalService`, `CatalogService` and `BillableResolver`. |
| `Canoe\Contracts` | The interfaces everything else is written against: `Billable`, plus the service and repository contracts. |
| `Canoe\Repositories` | Eloquent implementations of the billable, customer, subscription and transaction repositories. |
| `Canoe\Plans` | `Plan` describes a product; `PlanOffering` pairs it with one interval and is what a customer subscribes to. `PlanInventory` holds the plans a billable may buy. |
| `Canoe\Enums` | `BillingInterval`, `PortalState`, `SubscriptionStatus`, `ProrationBehavior`, `CancellationPolicy`, `CancellationTiming` and `PausePolicy`. |
| `Canoe\Portal` | What the portal renders: `PaymentMethod`, `UpcomingInvoice`, `AccountCredit`, `PricePreviews`, `OfferingPresenter`, `InvoicePresenter`. |
| `Canoe\Paddle` | `PaddleGateway`, the single way Canoe reaches Paddle, for reads and writes alike, with a caching decorator for the reads. |
| `Canoe\Billables` | `BillableRegistry` holds the configured billable types and each one's configuration. |
| `Canoe\Listeners` | Settling onto a new subscription, and releasing a pending checkout once any transaction completes. |
| `Canoe\Exceptions` | `BillingException` turns an expected failure into a message the portal shows: 409 for a subscription in the wrong state, 422 for an option that isn't offered, 502 when Paddle fails. |

## Drawing the portal

The portal page is the only Inertia response. Everything that needs a call to Paddle, except prices, is a **deferred prop**, so the page paints without waiting for it:

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as Canoe
    participant PD as Paddle
    B->>A: GET /billing
    A->>PD: previewPrices (plan cards)
    A-->>B: page: state, plans, trial, seats, routes, Paddle config
    Note over B: paints, with placeholders
    par four deferred groups
        B->>A: payments (last and next)
        A->>PD: the upcoming renewal
    and
        B->>A: payment-method
        A->>PD: the subscription's transactions
    and
        B->>A: invoices (with the upcoming one)
        A->>PD: the upcoming renewal
    and
        B->>A: account-credit
        A->>PD: credit balances
    end
    A-->>B: each group, as it's ready
```

1. The first render carries the current state:
   - plans with their prices (from `previewPrices`, the one Paddle call the first render makes);
   - the subscription's state and trial;
   - Paddle.js's settings (`environment` and `client_side_token`);
   - the URLs of the endpoints, scoped to the billable being shown (`/billing/{type}/{id}/…`), so a team's portal acts on the team.
2. The client then loads four groups in parallel, with a placeholder for each until it arrives: the last and next payment; the payment method; the invoices (the upcoming invoice, pinned to the top, counts as the first item on page 1); and the account credit.

`PortalController@show` returns `inertia('Portal', …)` behind `HandleCanoeInertiaRequests`, which sets Canoe's own root view and asset version for that route alone.

## Making a change

Everything else answers with JSON, because the frontend needs the payload rather than a new page: the checkout settings handed to `Paddle.Checkout.open()`, and the status the page polls while a webhook is on its way.

```text
on a customer action in the portal:
    fetch the endpoint (subscribe, change plan, cancel, pause, resume, payment method)
    if it answers with a checkout:   open Paddle's overlay with it
    if it answers with an error:     show the message at the top of the page
    otherwise:                       router.reload()   # redraw with fresh props
```

Paging the invoice table is an Inertia partial visit that replaces only the `invoices` prop.

From start to finish, a new subscription goes like this (see [Subscribing and checkout](04-checkout.md) for the diagram):

1. Subscribing calls a JSON endpoint that returns a `Paddle.Checkout.open(…)` configuration for an overlay checkout.
2. On `checkout.completed`, the frontend records the `checkout_id` with `POST /billing/{type}/{id}/pending-checkout`, and polls `GET /billing/{type}/{id}/status`. (Each endpoint is also available unscoped, as `/billing/status` and so on, acting on the default billable.)
3. When Paddle delivers the subscription webhook, Cashier creates the local subscription, and the page reloads into the subscribed state. A queued listener clears the pending checkout and cancels any other `default` subscription still billing the customer, retrying if Paddle fails. Subscriptions of any other type aren't Canoe's and are ignored.

## Replacing a service or repository

Every service and repository is bound to its contract in Canoe's service provider, so your app can rebind any of them from its own provider:

```php
use Canoe\Contracts\Services\CheckoutService;

$this->app->singleton(CheckoutService::class, App\Billing\OurCheckoutService::class);
```

That's the supported way to change how a checkout is built, how subscriptions are swapped, or where billing records are read from.

| Contract | Default | Replace it to… |
| --- | --- | --- |
| `Contracts\Services\CheckoutService` | `Services\CheckoutService` | add custom data or settings to every checkout |
| `Contracts\Services\SubscriptionService` | `Services\SubscriptionService` | change the rules for subscribing, swapping, cancelling or pausing |
| `Contracts\Services\PaymentMethodService` | `Services\PaymentMethodService` | find the payment method somewhere else |
| `Contracts\Services\InvoiceService` | `Services\InvoiceService` | list or link invoices differently |
| `Contracts\Services\PortalService` | `Services\PortalService` | change what the portal is drawn with |
| `Contracts\Services\BillableResolver` | `Services\BillableResolver` | resolve billables your own way |
| `Contracts\Repositories\*` | `Repositories\Eloquent*` | read billing records from somewhere else |

## See also

- [Subscribing and checkout](04-checkout.md) · [Billables and teams](11-billables-and-teams.md) · [Customizing](12-customizing.md)
