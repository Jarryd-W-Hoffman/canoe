# Free trials

Offer a free trial to customers who've never subscribed, without handing a second one to everyone who cancels and comes back.

![A new customer's plan cards: Starter shows a 14-day free trial badge under its price; Pro and Business have no trial.](images/new-customer.png)

## Why a trial has a price of its own

Paddle attaches a trial period to a **price**, not to a customer, and grants it to anyone who checks out on that price. A trial on your regular price would be given again to every customer who cancels and subscribes afresh.

So a trial lives on a separate price: the same product, amount and billing cycle as the regular one, plus the trial period. Canoe sells it only to customers who should get it.

```mermaid
flowchart TD
    S["Customer chooses Subscribe"] --> A{"allow_trials on<br/>this billable?"}
    A -->|no| R["Regular price<br/>pri_starter_monthly"]
    A -->|yes| E{"Has this billable ever<br/>held one of its plans?"}
    E -->|yes| R
    E -->|no| T{"Does the plan have<br/>a trial price?"}
    T -->|no| R
    T -->|yes| TP["Trial price<br/>pri_starter_monthly_trial"]
```

In pseudocode:

```text
function eligibleForTrial(billable):
    if trials are turned off for this billable:   return false
    return billable has never had a "default" subscription

function checkoutPrice(offering, billable):
    if eligibleForTrial(billable) and offering has a trial price:
        return offering.trialPrice
    return offering.regularPrice
```

## Offer a trial

1. In Paddle, create a second price for the plan: the same product, amount and billing cycle, plus the trial period.
2. Add it alongside the regular price:

   ```php
   [
       'name' => 'Starter',
       'monthly_id' => env('CANOE_STARTER_MONTHLY'),             // no trial
       'monthly_trial_id' => env('CANOE_STARTER_MONTHLY_TRIAL'), // 14-day trial
       'yearly_id' => env('CANOE_STARTER_YEARLY'),
   ],
   ```

3. Run `php artisan canoe:check-prices`. It errors if the regular price carries a trial, or the trial price doesn't.

The plan card shows the trial (**14-day free trial**) only to customers who'd get it.

If you published `config/canoe.php` before trial prices existed, add the `*_trial_id` keys to your copy yourself: publishing copies the file once, and package updates don't change it.

## Turn trials off

Set `allow_trials` to `false` on the billable. Everyone is sold the regular price, and no card mentions a trial, without removing the trial prices from each plan:

```php
'billables' => [
    'user' => [
        'model' => App\Models\User::class,
        'allow_trials' => false,
        'plans' => [/* ... */],
    ],
],
```

## During the trial

![Current plan: Starter (monthly), with the notice Your free trial ends on Nov 23, 2026.](images/trialing.png)

The portal shows when the trial ends, and the payment that follows. Cancelling a trial says up front that the customer won't be charged:

![Cancel your trial? End your trial now, or keep it until Nov 23, 2026. Either way, you will not be charged.](images/cancel-trial-dialog.png)

## After the trial

- A subscription that started on the trial price **stays on it** after the trial ends, billing the regular amount. Changing its seat count keeps it there.
- Moving to **another plan** always uses that plan's regular price: a plan change never grants a trial.

## Who doesn't get a trial

Canoe sells the regular price to anyone who has ever held one of the billable's plans, including a customer who ended a trial early, or who once paid for a plan that had no trial.

A subscription your application sells through Cashier under a type of its own, such as an add-on, doesn't count against the trial.

## Two things this doesn't cover

- **Remove any trial from your regular prices.** Canoe can't stop Paddle granting a trial that a price carries, so a returning customer checking out on a regular price with a trial would still get one. The plan cards would show it, which is how you'd notice, and `canoe:check-prices` flags it.
- **A new account is a new customer.** Eligibility is per billable, so someone who signs up again with another email address gets another trial. Guarding against that means identifying the person (by verified email, payment method or otherwise), which is your application's call.

## See also

- [Plans and prices](03-plans-and-prices.md) · [Subscribing and checkout](04-checkout.md) · [Cancelling, pausing and resuming](08-cancelling-and-pausing.md)
