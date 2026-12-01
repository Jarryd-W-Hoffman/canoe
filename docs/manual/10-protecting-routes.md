# Protecting routes

Keep the paid parts of your app for paying customers. The `subscribed` middleware lets a request through only while the billable is paying, and sends everyone else to the portal with a message saying why.

![The portal a past-due customer is sent to: a red message at the top reads Your last payment didn't go through. Update your payment method to keep using this.](images/past-due.png)

## How it works

```mermaid
flowchart TD
    R["Request to a<br/>subscribed route"] --> B{"Billable<br/>resolved?"}
    B -->|no| L["Redirect to the portal<br/>(login first, if a guest)"]
    B -->|yes| PD{"Past due?"}
    PD -->|yes| G{"strict, or past-due<br/>access off?"}
    G -->|yes| X1["Turn away: past_due"]
    G -->|no| OK["Let through"]
    PD -->|no| PA{"Paused?"}
    PA -->|yes| X2["Turn away: paused"]
    PA -->|no| S{"Subscribed?"}
    S -->|no| X3["Turn away: not_subscribed"]
    S -->|yes| OK
```

In pseudocode:

```text
function handle(request, type = the first configured billable):
    billable = resolve type's billable from the request
    if no billable:  redirect to the portal

    if billable is past due:
        if strict or CANOE_PAST_DUE_ACCESS is off:  turn away (past_due)
        else:                                       let through
    if billable is paused:        turn away (paused)
    if billable isn't subscribed: turn away (not_subscribed)
    let through

function turnAway(reason, message):
    if the request wants JSON:  respond 402 Payment Required { message, reason }
    else:                       redirect to the billable's portal, showing message
```

"Subscribed" includes a trial, and a subscription set to cancel or pause that's still in its paid period.

## Guard a route

```php
use Illuminate\Support\Facades\Route;

Route::middleware(['subscribed'])->group(function () {
    // Only reachable while subscribed...
});
```

A billable that isn't subscribed is redirected to its own billing portal with a message saying why. A JSON request gets `402 Payment Required` with a `reason`:

| `reason` | Why | Message |
| --- | --- | --- |
| `not_subscribed` | No subscription, or it has ended | "You are not subscribed." |
| `past_due` | A renewal payment failed | "Your last payment didn't go through. Update your payment method to keep using this." |
| `paused` | The subscription is paused | "Your subscription is paused. Resume it to keep using this." |

## When a payment fails

By default, a past-due customer is turned away and sent to update their payment method, where the portal shows them why and offers the update.

That's strict: most failures are an expired card or a cautious bank, and Paddle's retries recover them. To let past-due customers keep using your app while Paddle retries, set:

```dotenv
CANOE_PAST_DUE_ACCESS=true
```

Then guard whatever should still wait for payment with `subscribed.strict`, which turns a past-due customer away either way:

```php
Route::middleware(['subscribed'])->group(function () {
    // Kept while Paddle retries a failed payment, if you allow it...
});

Route::middleware(['subscribed.strict'])->group(function () {
    // Only while payments are up to date...
});
```

To tell a past-due customer anywhere else in your app (in a banner, say), ask the billable:

```php
@if (auth()->user()->isPastDue())
    <x-banner>Your last payment failed. <a href="{{ route('canoe.portal') }}">Update your card</a>.</x-banner>
@endif
```

Canoe decides about past-due customers itself, so Cashier's `Cashier::keepPastDueSubscriptionsActive()` doesn't change what these middleware do.

## More than one billable

If you bill more than one type of model, name the one a route depends on, so the middleware checks its subscription rather than the first configured billable:

```php
Route::middleware(['subscribed:team'])->group(function () {
    // Only reachable while the resolved team is subscribed...
});
```

`subscribed.strict:team` does the same for the strict form. See [Billables and teams](11-billables-and-teams.md).

## See also

- [Payment methods and invoices](09-payment-methods-and-invoices.md#when-a-payment-fails) · [Billables and teams](11-billables-and-teams.md) · [Configuration reference](13-configuration.md)
