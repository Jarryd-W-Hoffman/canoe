# Canoe user manual

Everything Canoe does, one feature at a time: what it's for, how it works, and how to set it up, step by step. New to Canoe? Start with **Getting started**, then dip into whatever you need.

![The billing portal for a customer on the Pro plan: their plan and next payment, the plan cards, their card on file and their invoices.](images/portal.png)

## Contents

| | Page | What's in it |
| --- | --- | --- |
| 🛶 | [Getting started](01-getting-started.md) | Installing Canoe and Cashier Paddle, setting up Paddle, your first plan, opening the portal |
| 🧭 | [The billing portal](02-the-portal.md) | A tour of what your customers see, and every state their subscription can be in |
| 🏷️ | [Plans and prices](03-plans-and-prices.md) | Plans, intervals, features and incentives, archiving a plan, checking your prices against Paddle |
| 🛒 | [Subscribing and checkout](04-checkout.md) | Paddle's overlay checkout, waiting on the webhook, and what happens when it lands |
| 🎁 | [Free trials](05-free-trials.md) | Trial prices, who gets a trial, and why it's set up this way |
| 👥 | [Seats](06-seats.md) | Billing per seat, choosing seats at checkout, changing them later |
| 🔁 | [Changing plans](07-changing-plans.md) | Switching plan or interval, proration, account credit, vetoing a plan |
| ⏸️ | [Cancelling, pausing and resuming](08-cancelling-and-pausing.md) | Your cancellation and pause policies, and what resuming does |
| 💳 | [Payment methods and invoices](09-payment-methods-and-invoices.md) | Updating a card, failed payments, the invoice list and downloads |
| 🛡️ | [Protecting routes](10-protecting-routes.md) | The `subscribed` and `subscribed.strict` middleware, and past-due grace |
| 🏢 | [Billables and teams](11-billables-and-teams.md) | Billing users, teams or both, resolving and authorizing the billable |
| 🎨 | [Customizing](12-customizing.md) | Brand, dark mode, translations, the root template, building the portal yourself, caching, rate limits |
| ⚙️ | [Configuration reference](13-configuration.md) | Every setting in `config/canoe.php`, and its environment variable |
| 🔧 | [How it works](14-how-it-works.md) | The architecture, a request from start to finish, and replacing a service |

## Conventions

- **Bold** names a button or heading as it appears in the portal.
- A **billable** is the model that pays: usually `App\Models\User`, sometimes a `Team`.
- A **customer** is the person using the portal, one of your users. **You** are the developer installing Canoe.
- Each page has a diagram of how its feature works, and the rules Canoe follows written out in **pseudocode**. Pseudocode is a plain-language sketch of the code, not the code itself: the source in [`src/`](../../src) is the last word.

## About the screenshots

The screenshots are taken of a demo customer by Canoe's own test suite, so they can be brought up to date whenever the portal changes:

```bash
npm run build
npx playwright install chromium   # once
npm run screenshots
```

[`tests/Manual/PortalStatesTest.php`](../../tests/Manual/PortalStatesTest.php) renders the real portal in each state, with Paddle faked, and [`scripts/screenshots.mjs`](../../scripts/screenshots.mjs) opens each one in a browser and writes the images into [`images/`](images).

The exception is Paddle's own checkout (the `checkout-*.png` images). Those were taken by hand: the portal opened a real checkout against a Paddle sandbox account, paid with Paddle's test card. So `npm run screenshots` doesn't retake them, and they show that sandbox account's seller name.
