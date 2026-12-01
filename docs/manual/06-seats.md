# Seats

Bill per seat (per member, per user, per whatever you call it) and let customers choose how many at checkout and change it later.

![Choose your plan with How many members? set to 3: each card shows its price per member, and the total for 3 members.](images/plans-seats.png)

## How it works

```mermaid
flowchart LR
    N["New customer"] -->|"How many members? 3"| CO["Checkout<br/>price × 3"]
    CO --> SUB["Subscription<br/>quantity 3"]
    SUB -->|"Manage seats: 5"| SW["Paddle swap<br/>same price × 5"]
    SW -->|"prorated, as<br/>configured"| SUB
```

- The seat count is the **quantity** on the Paddle subscription. Paddle multiplies the price by it.
- A new customer chooses seats above the plan cards before they subscribe. Each card shows the price per seat and the total.
- A subscriber changes seats under **Manage seats**. It's billed like any other change, by your [proration setting](07-changing-plans.md#how-a-change-is-billed).

## Turn on per-seat billing

Set `charge_per_seat` on the billable, and name the seat:

```php
'team' => [
    'model' => App\Models\Team::class,
    'charge_per_seat' => true,
    'seat_name' => 'member',
    'max_seats' => 100,
    'plans' => [/* ... */],
],
```

`seat_name` is used throughout the portal ("How many members?", "per member / month"). Its plural comes from Laravel's pluralizer, so write it in your application's language.

### Mix flat and per-seat plans

A plan can decide for itself with `per_seat`, so one billable can sell a flat plan beside per-seat ones (a Starter plan for one, say, and a Team plan per member):

```php
'charge_per_seat' => false,
'plans' => [
    ['name' => 'Starter', 'monthly_id' => env('CANOE_STARTER_MONTHLY')],
    ['name' => 'Team', 'monthly_id' => env('CANOE_TEAM_MONTHLY'), 'per_seat' => true],
],
```

The portal prices each card by its own plan, offers the seat picker when any plan is per seat (noting that only those plans are billed per seat), and checks a flat plan out for one.

## Change seats

![Manage seats: You are billed for each member on your subscription, with a stepper set to 5 and an Update seats button.](images/seat-manager.png)

1. Under **Manage seats**, use **+** and **−** to set the count.
2. Choose **Update seats**.

The subscription keeps its price, even if it's still the trial price, and only the quantity changes.

## The rules

```text
function seatsAllowed(billable, offering, seats):
    perSeat = offering's plan says per_seat, otherwise the billable's charge_per_seat
    refuse if seats > 1 and not perSeat
    # a flat plan is always one; a per-seat plan is 1 to max_seats
```

A subscription may have up to `max_seats` seats (100 by default). Without per-seat billing, every subscription is for one: Canoe refuses a request for more, and opens the checkout for a quantity of one.

## Lock the quantity in Paddle's checkout

Paddle's checkout shows a quantity control the customer can change, and Paddle has no checkout setting to hide it. What locks it is the **price**: give each price a minimum and maximum quantity in Paddle, and the checkout won't go outside them.

| Plan | Minimum | Maximum |
| --- | --- | --- |
| Flat | 1 | 1 (the quantity can't be changed) |
| Per seat | 1 | your `max_seats` |

Paddle caps each price's quantity at 100 unless the price allows more, so raise it on your Paddle prices when you raise `max_seats`. `canoe:check-prices` warns about prices that don't match.

## See also

- [Plans and prices](03-plans-and-prices.md) · [Billables and teams](11-billables-and-teams.md) · [Changing plans](07-changing-plans.md)
