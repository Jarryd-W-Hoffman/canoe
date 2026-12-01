# Cancelling, pausing and resuming

Customers can leave on their own, without emailing you. You decide what they're offered: cancel at the end of the period, cancel now, or let them choose, and whether they may pause instead.

![Cancel subscription? End it now and your access stops immediately, or let it run to the end of the period you have already paid for. Keep plan, At period end, Cancel now.](images/cancel-dialog.png)

## How it works

```mermaid
stateDiagram-v2
    direction LR
    active --> onGracePeriod: Cancel, at period end
    active --> canceled: Cancel now
    onGracePeriod --> active: Resume (free)
    onGracePeriod --> canceled: period ends
    active --> onPausedGracePeriod: Pause, at period end
    active --> paused: Pause, immediately
    onPausedGracePeriod --> active: Resume (free)
    onPausedGracePeriod --> paused: period ends
    paused --> active: Resume and pay (new period)
```

Every option is checked on the server too, so a request for one your policy doesn't offer is refused, not just hidden.

## Cancelling

`cancellation` (`CANOE_CANCELLATION`) decides what the portal offers:

| Value | What the customer gets |
| --- | --- |
| `end_of_period` (default) | The subscription runs until the period they paid for ends. |
| `immediately` | The subscription, and their access, end as soon as they confirm. |
| `customer_choice` | The portal asks which: **At period end** or **Cancel now**. |

To cancel, the customer chooses **Cancel subscription** under **Current plan**, reads what will happen, and confirms. A subscription set to cancel shows when it ends, with **Resume subscription** to call it off:

![Your subscription has been canceled and will end on Dec 14, 2026, with Resume subscription.](images/canceling.png)

```text
function cancel(billable, timing):
    timing = timing or your policy's default
    refuse if your policy doesn't offer timing

    if timing is immediately:
        refuse unless billable holds a live subscription (paused and set-to-cancel count)
    else:  # end of period
        refuse if there's no subscription, or it's already canceled or set to cancel
        refuse if it's paused: there's no period left to run out

    Paddle.cancel(subscription, immediately = timing is immediately)
```

Cancelling now is the way out of a subscription that's already set to cancel, which is why it's allowed there.

A trial or a past-due subscription gets its own wording: a trial says the customer won't be charged, and a past-due one says it ends at the end of the current period. Whether Paddle refunds any unused period is decided by your Paddle account, not by Canoe.

## Pausing

A customer can pause instead of cancelling, if you offer it. It's off by default:

```dotenv
CANOE_PAUSING=end_of_period   # or immediately; off by default
```

![Pause subscription? Your subscription will pause at the end of your current billing period, which you have already paid for. You won't be billed while it's paused, and you can resume it here at any time.](images/pause-dialog.png)

| Value | What happens |
| --- | --- |
| `off` (default) | No **Pause subscription** button. |
| `end_of_period` | It keeps running to the end of the period they paid for, then pauses. The portal says when, and they can call it off until then. |
| `immediately` | It pauses on the spot. The rest of the period is given up (Paddle credits nothing for it), and the portal says so before they confirm. |

A paused subscription isn't billed, and nothing about it can be changed until the customer resumes.

```text
function pause(billable):
    refuse if your policy is off
    refuse if there's no subscription, or it's canceled
    refuse if it's paused or set to pause already
    refuse if it's past due      # put the payment right first
    refuse if it's set to cancel # resume it first
    Paddle.pause(subscription, immediately = your policy is immediately)
```

The [`subscribed` middleware](10-protecting-routes.md) treats a paused customer as not paying, and sends them to billing with a `reason` of `paused`.

## Resuming

**Resume subscription** puts a subscription back the way it was. That means one of three things:

```text
function resume(billable):
    if subscription is paused or set to pause:
        Paddle.resume(subscription)          # a paused one starts a new period, billed now
    else if subscription is set to cancel:
        Paddle.stopCancelation(subscription) # free: the period's already paid for
    else:
        refuse: there's nothing to resume
```

Calling off a scheduled cancellation or pause costs nothing. Resuming a **paused** subscription starts a new billing period that day and bills it straight away, so the portal asks first:

![Resume subscription? Resuming starts a new billing period today, and you'll be charged for it straight away. Stay paused, or Resume and pay.](images/resume-dialog.png)

That's why `end_of_period` is usually the kinder pause policy: it gives up nothing of what the customer paid for.

## See also

- [The billing portal](02-the-portal.md) · [Protecting routes](10-protecting-routes.md) · [Configuration reference](13-configuration.md)
