# Payment methods and invoices

Customers can see the card or PayPal account they're billed with, replace it, and download every invoice, without you building any of it.

![Payment method: Your current payment method is a Visa credit card ending in 4242 that expires on 08/2029, with Update payment method.](images/payment-method.png)

## The payment method on file

The **Payment method** section describes it in a sentence: "a Visa credit card ending in 4242 that expires on 08/2029", or "PayPal (sam@example.com)".

Paddle doesn't list a subscription's card among the customer's saved payment methods (that list stays empty for a customer who has only ever subscribed), so Canoe finds it another way:

```text
function paymentMethod(subscription):
    transaction = the subscription's most recent completed transaction that took a payment
                  # the original checkout, a renewal, or a payment method change
    if transaction:  return how it was paid
    return the customer's first saved payment method, if any   # last resort
```

It's never cached, so a customer always sees the method they just added.

## Update the payment method

1. Choose **Update payment method**.
2. Paddle's checkout opens with a payment method update: the customer enters a new card, or chooses PayPal.

   ![Paddle's Update your payment method overlay for the Pro, Monthly subscription: PayPal, or a new card's number, name, expiry and security code, with Update payment method.](images/checkout-update-card.png)

3. When the overlay closes, the section reloads with the new method.

```mermaid
sequenceDiagram
    actor C as Customer
    participant P as Portal
    participant A as Canoe
    participant PD as Paddle
    C->>P: Update payment method
    P->>A: PUT /billing/subscription/payment-method
    A->>PD: create an update-payment-method transaction
    PD-->>A: txn_…
    A-->>P: checkout for that transaction
    P->>PD: Paddle.Checkout.open({ transactionId })
    C->>PD: enters the new card
    PD-->>P: checkout.completed
    P->>A: reload paymentMethod, state
```

Each update creates a Paddle transaction, which is one reason the portal's endpoints are [rate limited](12-customizing.md#rate-limits). It's available while the subscription is active, on a trial or past due.

## When a payment fails

When a renewal payment fails, the subscription is **past due**. Paddle retries the payment for a while, then cancels or pauses the subscription, as your Paddle payment recovery settings say.

![The past-due portal, asking the customer to update their payment method, with Update payment method on every plan card.](images/past-due.png)

The portal tells the customer, and every plan card's button becomes **Update payment method**. The update checkout collects the past-due balance along with the new method, so updating the card is what pays what's owed.

Whether a past-due customer can keep using your app meanwhile is up to you: see [Protecting routes](10-protecting-routes.md#when-a-payment-fails).

## Invoices

![The invoice list: an Upcoming row for the Dec 14, 2026 to Jan 14, 2027 billing period, marked Scheduled, then four past invoices with View PDF links.](images/invoices.png)

- **The upcoming renewal** is pinned to the top of page 1, with its billing period and amount, marked **Scheduled**. If account credit pays some or all of it, that's spelled out (see [Account credit](07-changing-plans.md#account-credit)).
- **Past invoices** follow, newest first: every completed transaction Cashier has recorded, with its number, date and amount.
- **View PDF** opens the invoice. Canoe asks Paddle for a link to the PDF and redirects there, so invoices are always Paddle's own.
- The list shows 5 to a page, the upcoming renewal counting as one of page 1's. Paging replaces only the invoices, not the whole page.

If Paddle hasn't produced an invoice yet (just after a payment, say), the customer is told to try again shortly.

## Tips

- **Invoice details** (your company's address, tax number, the invoice prefix) are set in Paddle.
- **A customer's own details** (their address and tax number) are entered in Paddle's checkout.

## See also

- [Protecting routes](10-protecting-routes.md) · [Changing plans](07-changing-plans.md#account-credit) · [How it works](14-how-it-works.md)
