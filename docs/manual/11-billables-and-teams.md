# Billables and teams

A **billable** is whatever pays: a `User`, a `Team`, an `Organization`. Canoe can bill one type or several, each with its own plans, and works out from each request which one the customer is acting for.

![Manage seats for a team billed per member: You are billed for each member on your subscription.](images/seat-manager.png)

## Bill users

Billing a `User` needs nothing beyond `model` and `plans`. The billable is the signed-in user, and a request can only reach that user's billing:

```php
'billables' => [
    'user' => [
        'model' => App\Models\User::class,
        'plans' => [/* ... */],
    ],
],
```

## Bill teams

For a `Team`, tell Canoe how to find the team from a request (the **resolver**) and who may manage its billing (**authorize**). They're closures, so they live in `App\Providers\CanoeServiceProvider`, not in the config file:

```php
// config/canoe.php: the data
'team' => [
    'model' => App\Models\Team::class,
    'charge_per_seat' => true,
    'seat_name' => 'member',
    'plans' => [/* ... */],
],
```

```php
// App\Providers\CanoeServiceProvider: the behavior
use Canoe\Canoe;
use Canoe\Contracts\Billable;
use Illuminate\Http\Request;

Canoe::billable(Team::class)
    ->resolveUsing(fn (Request $request) =>
        $request->user()?->currentTeam ?? $request->route('team'))
    ->authorizeUsing(fn (Request $request, Billable $team) =>
        $request->user()?->ownsTeam($team) || $request->user()?->belongsToTeam($team));
```

The `Team` model uses `HasBilling` and implements `Billable`, just as a user would (see [Getting started](01-getting-started.md#make-a-model-billable)).

## Which billable a request acts on

Every portal URL can name its billable:

```text
GET /billing                 the default billable, from its resolver
GET /billing/{type}/{id}     a specific one, e.g. /billing/team/1
```

The portal itself always uses the scoped form for its endpoints (`/billing/team/1/subscription`, …), so a team's portal acts on the team. Every endpoint resolves and authorizes the billable before its controller runs:

```mermaid
flowchart LR
    R["Request<br/>/billing/team/1/..."] --> T{"type configured?"}
    T -->|no| N404["404"]
    T -->|yes| F["find Team 1<br/>(or use the resolver,<br/>with no id)"]
    F -->|not found| N404
    F --> A{"may access?"}
    A -->|no| N403["403"]
    A -->|yes| C["Controller"]
```

```text
function resolveBillable(request):
    configuration = the billable type named in the URL, or the first configured
    if none:  404

    billable = id in URL ? find(configuration.model, id)
                         : configuration.resolver(request)
    if none:  404

    if configuration has authorize:
        allowed = authorize(request, billable)
    else:
        allowed = billable is the one the resolver returns for this request
    if not allowed:  403
    return billable
```

So without an `authorize` callback, `/billing/user/123` is refused unless the resolver would have returned user 123 anyway. Configure `authorize` whenever the portal can be scoped to a billable the resolver doesn't pick, such as a team named in the URL.

## Link to a team's portal

```blade
<a href="{{ route('canoe.portal', ['type' => 'team', 'id' => $team->id]) }}">Team billing</a>
```

## Per-billable settings

| Key | What it does |
| --- | --- |
| `model` | The Eloquent model. |
| `dashboard_url` | Where **Return to application** goes, for this billable. |
| `seat_name` | What a seat is called. See [Seats](06-seats.md). |
| `charge_per_seat` | Bill every plan per seat. |
| `max_seats` | The most seats a subscription may have (default 100). |
| `allow_trials` | `false` turns off [free trials](05-free-trials.md) for this billable. |
| `plans` | Its plans. See [Plans and prices](03-plans-and-prices.md). |

## See also

- [Protecting routes](10-protecting-routes.md#more-than-one-billable) · [Seats](06-seats.md) · [How it works](14-how-it-works.md)
