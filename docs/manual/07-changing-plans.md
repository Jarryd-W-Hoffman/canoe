# Changing plans

A subscriber can move to another plan, or to the other interval of the same plan, from the plan cards. The change goes through straight away, billed the way you choose.

![Change your plan? You will be charged a prorated amount immediately when you change plans. New plan: Starter (monthly), with Keep plan and Change plan.](images/change-plan-dialog.png)

## Change plan

1. On the plan card, choose **Change plan**. (To switch interval, flip **Monthly** / **Yearly** first. The card you're on reads **Current plan**.)
2. The portal says how the change will be billed, and asks to confirm.
3. Choose **Change plan**. The portal reloads on the new plan.

No checkout is needed: Paddle charges the card on file.

```mermaid
sequenceDiagram
    actor C as Customer
    participant P as Portal
    participant A as Canoe
    participant PD as Paddle
    C->>P: Change plan on Starter, confirm
    P->>A: PUT /billing/subscription
    A->>A: checks (below)
    A->>PD: swap subscription to Starter's price, with proration
    PD-->>A: updated subscription
    A-->>P: ok
    P->>P: reload
```

## The rules

```text
function changePlan(billable, offering, seats):
    refuse unless billable has a valid subscription
    refuse if your plan eligibility check vetoes the offering
    refuse if seats > 1 and the plan isn't billed per seat

    staying = offering is the price the subscription is already on
    refuse if staying and seats weren't given      # nothing would change

    price = staying ? current price      # a seat change keeps it, trial price and all
                    : offering's regular price   # a plan change never grants a trial
    Paddle.swap(subscription, price × seats, proration = your prorates setting)
```

While a subscription is past due, the plan cards offer **Update payment method** instead; while it's paused, **Resume to change plan**.

## How a change is billed

`prorates` (`CANOE_PRORATES`) decides, and the portal tells the customer before they confirm:

| Value | What happens | The portal says |
| --- | --- | --- |
| `prorated_immediately` (default) | The difference for the rest of the period is charged or credited now | "You will be charged a prorated amount immediately when you change plans." |
| `prorated_next_billing_period` | The difference is added to the next invoice | "The prorated difference for the rest of this billing period will be added to your next invoice." |
| `full_immediately` | The new plan's full price is charged now | "You will be charged the new plan's full price immediately." |
| `full_next_billing_period` | The new plan's full price is charged on the next invoice | "You will be charged the new plan's full price on your next invoice." |
| `do_not_bill` | Nothing now; the new price applies from the next renewal | "You will not be charged for the change; the new price applies from your next renewal." |

## Account credit

When a customer moves to a cheaper plan partway through a period and the change is prorated, Paddle doesn't refund the difference: it keeps it as **credit** on the customer, in that currency. Paddle spends that credit on their renewals and plan changes before charging their card (though not on a new checkout), and it stays with the customer if they cancel.

![Current plan: Starter (monthly). Next payment: $0.00 on Dec 14, 2026. Your $19.00 renewal is covered by your account credit. Account credit: $56.00.](images/account-credit.png)

The portal shows the credit a customer has, and when a renewal is paid from it, says so ("Your $19.00 renewal is covered by your account credit.") rather than a bare `$0.00` that would read like a free plan. Credit is read fresh from Paddle each time, never cached.

```text
renewal = Paddle's next scheduled transaction
due     = renewal.grand_total        # what's left after credit
credit  = renewal.credit
if credit > 0 and due == 0:  "Your {total} renewal is covered by your account credit."
if credit > 0 and due > 0:   "{total} renewal, less {credit} account credit."
```

A large downgrade early in a yearly plan can leave credit that only renewals will use up. If you'd rather not create credit, bill plan changes with `prorated_next_billing_period` or `do_not_bill`. Refunding credit as money is done in Paddle.

## Veto a plan

Decide in code whether a billable may move onto a plan: say, a downgrade that would leave a team with more members than the smaller plan allows. In `App\Providers\CanoeServiceProvider`:

```php
use Canoe\Canoe;
use Canoe\Contracts\Billable;
use Canoe\Plans\PlanOffering;
use Illuminate\Validation\ValidationException;

Canoe::billable(App\Models\Team::class)
    ->checkPlanEligibility(function (Billable $team, PlanOffering $offering) {
        $limit = $offering->options()['max_members'] ?? null;

        if ($limit !== null && $team->members()->count() > $limit) {
            throw ValidationException::withMessages([
                'plan' => 'Remove some members before moving to this plan.',
            ]);
        }
    });
```

Throw a `ValidationException` to refuse, and the portal shows its message. The check runs on new subscriptions and plan changes alike.

A `PlanOffering` is a plan paired with one billing interval: the unit a customer subscribes to. It has `name()`, `interval`, `priceId`, `features()`, `incentive()` and `options()` (your plan's `options` from the config).

## See also

- [Plans and prices](03-plans-and-prices.md) · [Seats](06-seats.md) · [Configuration reference](13-configuration.md)
