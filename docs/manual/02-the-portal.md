# The billing portal

The portal is the one page your customers manage their subscription on. It's at `/billing` (you can [change the path](13-configuration.md)), and it shows only what makes sense for where the customer is: a new customer sees plans to subscribe to, a subscriber sees their plan and how to change it.

![The portal for a subscriber: Current plan with Pause and Cancel buttons, the plan cards, the payment method and the invoices.](images/portal.png)

## What's on the page

From top to bottom:

| Section | What it shows | Shown |
| --- | --- | --- |
| **Header** | Your app's name or logo, and **Return to application** (your `dashboard_url`) | Always |
| **Current plan** | The plan and interval, the next and last payment, account credit, notices about a trial, a failed payment, a cancellation or a pause, and the buttons to pause, cancel or resume | Always |
| **Choose your plan** | A card for each plan, the **Monthly** / **Yearly** switch, and a line saying how plan changes are billed | Always |
| **Manage seats** | The seat count, with **Update seats** | Billing per seat, once subscribed |
| **Payment method** | The card or PayPal account on file, with **Update payment method** | Once subscribed |
| **Invoices** | The upcoming renewal, then every invoice, newest first, with **View PDF** | Always |
| **Footer** | Links to your terms and privacy policy | Always |

The page paints straight away. Whatever needs a call to Paddle (the payments, the payment method, the invoices and the account credit) shows a placeholder and fills in as it arrives.

## How the portal decides what to show

Every subscription is in exactly one **state**, worked out from Cashier's copy of it each time the page loads:

```mermaid
stateDiagram-v2
    direction LR
    [*] --> none
    none --> pending: checkout completed
    pending --> trialing: webhook, trial price
    pending --> active: webhook
    pending --> none: wait expires
    trialing --> active: trial ends, paid
    active --> past_due: renewal fails
    past_due --> active: card updated, paid
    active --> onGracePeriod: cancel at period end
    onGracePeriod --> active: resume
    onGracePeriod --> none: period ends
    active --> onPausedGracePeriod: pause at period end
    onPausedGracePeriod --> active: resume
    onPausedGracePeriod --> paused: period ends
    active --> paused: pause now
    paused --> active: resume and pay
    active --> none: cancel now
```

The checks run in order, and the first that matches wins:

```text
function portalState(subscription, hasPendingCheckout):
    if subscription is canceled but its paid period hasn't ended:  return onGracePeriod
    if subscription is set to pause but its period hasn't ended:   return onPausedGracePeriod
    if subscription is paused:                                     return paused
    if subscription is on a free trial:                            return trialing
    if subscription's last renewal payment failed:                 return past_due
    if subscription is otherwise valid:                            return active
    if the customer finished a checkout we're still waiting on:    return pending
    return none
```

`active`, `trialing`, `onGracePeriod` and `onPausedGracePeriod` all count as in good standing: the customer has what they paid for.

## The states, as your customers see them

### Not subscribed

**You are not subscribed yet.** The plan cards each have **Subscribe**. A plan with a trial price shows the trial (**14-day free trial**) to customers who'd get one. See [Subscribing and checkout](04-checkout.md).

### Confirming payment

![A yellow banner across the top: We are confirming your payment. Your subscription will appear here shortly.](images/pending.png)

The customer has paid, and Paddle hasn't confirmed the subscription yet. The banner stays until the webhook lands, then the page reloads into their plan.

### On a free trial

![Current plan: Starter (monthly), with the notice Your free trial ends on Nov 23, 2026.](images/trialing.png)

The trial's end date is shown, along with the payment that follows it. The customer can cancel (and isn't charged), pause, or change plan. See [Free trials](05-free-trials.md).

### Active

![Current plan: Pro (monthly), next payment $49.00 on Dec 14, 2026, with Pause subscription and Cancel subscription.](images/current-plan.png)

Everything is available: change plan, change seats, update the payment method, pause (if you [offer it](08-cancelling-and-pausing.md#pausing)) and cancel.

### Payment failed

![The past-due portal: a red notice under Current plan saying the most recent payment failed, and every plan card's button reads Update payment method.](images/past-due.png)

A renewal payment failed, and Paddle is retrying it. The customer is asked to update their payment method, and every plan card's button does just that. They can still cancel. See [Payment methods and invoices](09-payment-methods-and-invoices.md#when-a-payment-fails).

The red message at the top is what the [`subscribed` middleware](10-protecting-routes.md) says when it sends a customer here from a page they couldn't use.

### Set to cancel

![Current plan: Pro (monthly), with the notice Your subscription has been canceled and will end on Dec 14, 2026, and a Resume subscription button.](images/canceling.png)

The subscription runs until the end of the period they paid for. **Resume subscription** calls the cancellation off, at no charge.

### Set to pause

![Current plan: Pro (monthly), with the notice Your subscription will pause on Dec 14, 2026. Resume it to keep it running.](images/pausing.png)

The same, for a pause: it takes effect at the end of the period, and **Resume subscription** calls it off.

### Paused

![The paused portal: a notice that the subscription is paused, a Resume subscription button, and plan cards reading Resume to change plan.](images/paused.png)

Nothing is billed, and nothing can be changed until the customer resumes, which starts and bills a new period. See [Cancelling, pausing and resuming](08-cancelling-and-pausing.md#resuming).

## Dark mode

![The same portal in dark mode.](images/portal-dark.png)

The portal follows the customer's system setting, and opens Paddle's checkout to match:

![Paddle's checkout in its dark theme, opened from the portal in dark mode.](images/checkout-details-dark.png)
 See [Customizing](12-customizing.md#brand-and-dark-mode) for a logo that works on both.

## Tips

- **Link to it from your app's menu:** `route('canoe.portal')`.
- **Errors are shown at the top** of the page, in the customer's language, and dismissed with **×**.

## See also

- [Subscribing and checkout](04-checkout.md) · [Cancelling, pausing and resuming](08-cancelling-and-pausing.md) · [Protecting routes](10-protecting-routes.md)
