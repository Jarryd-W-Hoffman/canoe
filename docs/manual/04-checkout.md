# Subscribing and checkout

A new customer picks a plan, pays in Paddle's checkout, and lands back in the portal on their new plan. Paddle takes the payment, so card details never touch your servers.

![A new customer's portal, with Subscribe on each plan card.](images/new-customer.png)

## How it works

A completed checkout doesn't mean the subscription exists yet: Paddle confirms it by webhook, a moment later. So the portal records the checkout and waits.

```mermaid
sequenceDiagram
    actor C as Customer
    participant P as Portal (browser)
    participant A as Your app (Canoe)
    participant PD as Paddle
    participant Q as Queue worker

    C->>P: Subscribe on Pro
    P->>A: POST /billing/subscription
    A->>PD: create the customer (first time only)
    A-->>P: checkout settings
    P->>PD: Paddle.Checkout.open(...)
    C->>PD: pays in the overlay
    PD-->>P: checkout.completed
    P->>A: POST /billing/pending-checkout
    Note over P: "We are confirming your payment"
    loop every 3 seconds
        P->>A: GET /billing/status
    end
    PD->>A: subscription.created webhook
    A->>A: Cashier stores the subscription
    A->>Q: settle the new subscription
    Q->>PD: cancel any old subscription
    P->>A: status: subscribed
    P->>P: reload into the new plan
```

## Subscribe

1. The customer chooses **Subscribe** on a plan card.
2. Canoe checks they may buy it, then hands the portal a checkout for that plan's price:

   ```text
   function subscribe(billable, offering, seats):
       refuse if billable already has a live subscription (paused counts)
       refuse if billable has a checkout we're still waiting on
       refuse if your plan eligibility check vetoes the offering
       refuse if seats > 1 and the plan isn't billed per seat

       customer = billable's Paddle customer, or create one now
       price    = offering's trial price if the billable is eligible for a trial,
                  otherwise its regular price
       return a checkout for customer, price × seats
   ```

3. Paddle's overlay opens over the portal, in the customer's language and in light or dark to match the portal. Their email is filled in; they add their country and postcode, which Paddle uses to work out tax:

   ![Paddle's checkout over the portal, on Your details: an order summary for Pro, Monthly at $69.00, and the customer's email, country and ZIP code, with Continue.](images/checkout-details.png)

4. They pay by card or PayPal:

   ![The checkout's Payment step: Pro, Monthly at $75.12 including tax, with PayPal, a test Visa card filled in, and Subscribe now.](images/checkout-payment.png)

5. The overlay closes, and the portal shows **We are confirming your payment** until the subscription arrives.

![A yellow banner: We are confirming your payment. Your subscription will appear here shortly.](images/pending.png)

If the payment fails (a declined card, say), the portal says so, and nothing is recorded as pending.

## Waiting on the webhook

The portal checks every 3 seconds whether the subscription has arrived. When it has, the page reloads into the subscribed state.

A webhook that never arrives would leave the customer watching that banner on every page load forever, so the wait expires after `CANOE_PENDING_CHECKOUT_TTL` seconds (10 minutes by default). The portal then falls back to whatever it can actually see. Set it to `0` to wait indefinitely.

```text
function pendingCheckout(billable):
    if billable is subscribed:                     return none   # it arrived
    if no checkout recorded:                       return none
    if TTL > 0 and recorded more than TTL ago:     return none   # give up waiting
    return the recorded checkout
```

While a checkout is pending, Canoe won't sell the customer another: a second checkout would have them paying for two subscriptions.

> [!TIP]
> Paddle can't reach `127.0.0.1`, so locally a subscribe always waits out the TTL. Use a tunnel, as described in [Getting started](01-getting-started.md#try-it-locally).

## When the subscription arrives

Cashier stores the subscription from the webhook, and Canoe settles the customer onto it, on the queue:

```text
on subscription created (queued, up to 5 tries, backing off 10s, 1m, 5m, 15m):
    ignore it unless it's Canoe's own type ("default")
    clear the customer's pending checkout
    for each other "default" subscription still billing this customer:
        skip it if it's already set to cancel
        cancel it at Paddle
```

So a customer is never charged for two plans at once, even if they somehow checked out twice. A failure is retried: Paddle won't send the webhook again once Cashier has stored the subscription, so the queue is the only second chance.

Any completed transaction, not just a subscription, also clears the pending checkout. A checkout that creates no subscription (a payment method update, for one) would otherwise leave the portal waiting for nothing.

## Tips

- **Test cards:** `4242 4242 4242 4242` pays; `4000 0000 0000 0002` is declined; `4000 0038 0000 0446` asks for 3D Secure.
- **The checkout's language** follows your app's locale. See [Translations](12-customizing.md#translate-the-portal).
- **Run a queue worker** in production, so settling is retried if Paddle has a bad moment.

## See also

- [Free trials](05-free-trials.md) · [Seats](06-seats.md) · [How it works](14-how-it-works.md)
