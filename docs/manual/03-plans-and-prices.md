# Plans and prices

You describe your plans in `config/canoe.php`, and Paddle holds their prices. Each plan becomes a card in the portal, priced by asking Paddle, so the amount shown is always what the customer will pay, in their currency and with tax as Paddle works it out.

![The plan cards on yearly billing: Starter at $190.00, Pro at $490.00 and Business at $990.00 a year, each with Save 2 months.](images/plans-yearly.png)

## How it works

```mermaid
flowchart LR
    subgraph config["config/canoe.php"]
        P["Plan: Pro<br/>monthly_id, yearly_id,<br/>features, incentives"]
    end
    P --> M["Offering: Pro, monthly<br/>pri_pro_monthly"]
    P --> Y["Offering: Pro, yearly<br/>pri_pro_yearly"]
    M & Y -->|"previewPrices"| PD["Paddle<br/>pricing preview"]
    PD --> C["Plan cards<br/>$49.00 / month<br/>$490.00 / year"]
```

- A **plan** describes a product: its name, description and features.
- An **offering** is a plan paired with one billing interval. It's what a customer actually subscribes to, and it has one Paddle price.
- The portal asks Paddle to price every offering in one call (`previewPrices`) when the page is drawn.

## Add a plan

1. Create the product and its prices in Paddle. Each price must be recurring, and must **not** carry a trial (trials go on [prices of their own](05-free-trials.md)).
2. Add the plan to its billable in `config/canoe.php`:

   ```php
   'billables' => [
       'user' => [
           'model' => App\Models\User::class,
           'plans' => [
               [
                   'name' => 'Pro',
                   'short_description' => 'For growing teams that ship every week.',
                   'monthly_id' => env('CANOE_PRO_MONTHLY'),
                   'yearly_id' => env('CANOE_PRO_YEARLY'),
                   'features' => [
                       'Unlimited projects',
                       'Priority support',
                       '-- Audit log',
                   ],
                   'yearly_incentive' => 'Save 2 months',
               ],
           ],
       ],
   ],
   ```

3. Put the price IDs in `.env`, and [check them](#check-your-prices).

The `billables` section is plain data, so `php artisan config:cache` keeps working. Anything that needs a closure goes in a service provider instead (see [Billables and teams](11-billables-and-teams.md)).

### Plan keys

| Key | What it does |
| --- | --- |
| `name` | The plan's name, on its card and in the portal. |
| `short_description` | Optional. One line under the name. |
| `monthly_id` / `yearly_id` | The Paddle price for each interval. Configure only one to sell a single interval. These prices must not carry a trial. |
| `monthly_trial_id` / `yearly_trial_id` | Optional. The same price with a trial period, sold only to customers who've never subscribed. See [Free trials](05-free-trials.md). |
| `features` | Bullet points on the card. Start one with `--` to show it as not included (struck through). |
| `monthly_incentive` / `yearly_incentive` | Optional. A badge for that interval, such as "Save 2 months". |
| `options` | Anything else you'd like to attach to the plan, read back with `$offering->options()`. |
| `archived` | `true` hides the plan from new subscribers. Existing subscribers keep it. |
| `per_seat` | Optional. `true` or `false` bills this plan per seat, or not, whatever the billable says. See [Seats](06-seats.md). |

### Monthly or yearly

The **Monthly** / **Yearly** switch appears when any plan has both. The portal opens on the interval the customer is subscribed to, or monthly for a new customer.

## Check your prices

Canoe relies on each Paddle price being set up the way your configuration says, and that's done by hand in Paddle, out of Canoe's sight. `canoe:check-prices` reads every configured price and tells you where the two disagree:

```bash
php artisan canoe:check-prices
```

```text
 ERROR user › Starter › monthly_id (pri_01kd…) carries a 7-day trial, so every
       customer gets one, returning customers included. Remove it, and put
       the trial on a separate price as monthly_trial_id.
 WARN  user › Pro › monthly_id (pri_01m2…) lets the customer change the quantity
       at checkout, up to 999999, though the plan is not billed per seat.
       Set its maximum quantity to 1 in Paddle.

Checked 6 prices: 1 error, 1 warning.
```

In pseudocode, for each configured price:

```text
for each billable, plan and configured price:
    price = Paddle.getPrice(id)

    error   if price is missing, archived, or one-time rather than recurring
    error   if it's a monthly_id that doesn't bill monthly, or a yearly_id that doesn't bill yearly
    error   if it's a regular price with a trial period
    error   if it's a *_trial_id price without one
    error   if the plan is per seat and the price allows fewer seats than max_seats

    warning if the plan isn't per seat and the price lets the customer change the quantity
    warning if the plan is per seat and the price won't sell a single seat
    warning if it's a trial price that costs something other than its regular price

exit with failure if there were errors (or any warnings, with --strict)
```

It only reads from Paddle, so it's safe to run anywhere. Run it in CI against your sandbox, or before a deploy, to catch a price someone changed in the dashboard.

## Retire a plan

Set `'archived' => true`. The plan disappears from the cards for new customers, and anyone already on it keeps it, renewing as normal, until they change plan.

## Tips

- **Sell only yearly:** leave out `monthly_id`, and the switch disappears.
- **Prices in other currencies** are Paddle's: set them on the price in Paddle, and the portal shows whichever Paddle picks for the customer.
- **Archived your Paddle price?** `canoe:check-prices` will tell you before a customer does.

## See also

- [Free trials](05-free-trials.md) · [Seats](06-seats.md) · [Changing plans](07-changing-plans.md#veto-a-plan)
