<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Billing Portal Path
    |--------------------------------------------------------------------------
    |
    | This is the URI path where the billing portal will be available. The
    | portal is a self-contained Inertia application with its own compiled
    | assets, so your application needs no frontend setup of its own.
    |
    */

    'path' => env('BILLKIT_PATH', 'billing'),

    /*
    |--------------------------------------------------------------------------
    | Portal Middleware
    |--------------------------------------------------------------------------
    |
    | These middleware will be applied to the billing portal routes. The
    | "web" middleware group is required for sessions and CSRF protection.
    | Add any additional authentication middleware so only authenticated
    | users can access the portal.
    |
    */

    'middleware' => ['web', 'auth'],

    /*
    |--------------------------------------------------------------------------
    | Plan Change Proration
    |--------------------------------------------------------------------------
    |
    | How a plan change is billed. Accepted values are the cases of the
    | BillKit\Enums\ProrationBehavior enum: "prorated_immediately",
    | "prorated_next_billing_period", "full_immediately",
    | "full_next_billing_period" and "do_not_bill". The default prorates
    | the price difference and invoices the customer immediately.
    |
    */

    'prorates' => env('BILLKIT_PRORATES', 'prorated_immediately'),

    /*
    |--------------------------------------------------------------------------
    | Paddle Response Cache
    |--------------------------------------------------------------------------
    |
    | Rendering the portal costs several calls to the Paddle API. Set a TTL
    | in seconds to cache the answers that tolerate being slightly stale,
    | such as plan pricing and the next scheduled payment. Payment methods
    | are never cached, so a customer always sees the one they just added.
    | A TTL of zero disables caching entirely.
    |
    */

    'cache' => [
        'store' => env('BILLKIT_CACHE_STORE'),
        'ttl' => (int) env('BILLKIT_CACHE_TTL', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pending Checkout Expiry
    |--------------------------------------------------------------------------
    |
    | After a customer completes a checkout the portal waits for Paddle to
    | confirm it by webhook. If that webhook never arrives the customer
    | would wait forever, so the wait expires after this many seconds and
    | the portal falls back to the subscription state it can actually see.
    | Set it to zero to wait indefinitely.
    |
    */

    'pending_checkout_ttl' => (int) env('BILLKIT_PENDING_CHECKOUT_TTL', 600),

    /*
    |--------------------------------------------------------------------------
    | Cancellation
    |--------------------------------------------------------------------------
    |
    | How the portal lets a customer cancel. "end_of_period" keeps their
    | access until the period they have paid for runs out, "immediately"
    | ends the subscription on the spot, and "customer_choice" asks them
    | which they want. Whether Paddle refunds any of the unused period is
    | decided by your Paddle account, not here.
    |
    */

    'cancellation' => env('BILLKIT_CANCELLATION', 'end_of_period'),

    /*
    |--------------------------------------------------------------------------
    | Pausing
    |--------------------------------------------------------------------------
    |
    | Whether the portal lets a customer pause their subscription instead of
    | cancelling it. "off" offers no pause. "end_of_period" pauses it when
    | the period they have paid for ends, so they keep what they paid for;
    | "immediately" pauses it on the spot. A paused subscription is not
    | billed, and the customer resumes it from the portal when they like.
    |
    */

    'pausing' => env('BILLKIT_PAUSING', 'off'),

    /*
    |--------------------------------------------------------------------------
    | Past Due Access
    |--------------------------------------------------------------------------
    |
    | When a renewal payment fails, the subscription is past due and Paddle
    | retries the payment for a while, then cancels or pauses it, as your
    | Paddle payment recovery settings say. By default the "subscribed"
    | middleware turns a past-due customer away to billing to fix their
    | payment method. Set this to true to let them keep using routes
    | guarded by "subscribed" while Paddle retries; routes guarded by
    | "subscribed.strict" turn them away either way.
    |
    */

    'past_due_access' => (bool) env('BILLKIT_PAST_DUE_ACCESS', false),

    /*
    |--------------------------------------------------------------------------
    | Checkout Language
    |--------------------------------------------------------------------------
    |
    | The language Paddle's checkout opens in. "app" follows your
    | application's locale, as the portal does, falling back to your
    | fallback locale's language where Paddle has no checkout in it. Name
    | one of the locale codes Paddle supports, such as "de" or "pt-BR", to
    | always open it in that language, or set it to null to let Paddle
    | follow the customer's browser.
    |
    */

    'checkout_locale' => env('BILLKIT_CHECKOUT_LOCALE', 'app'),

    /*
    |--------------------------------------------------------------------------
    | Branding
    |--------------------------------------------------------------------------
    |
    | The brand color is used to theme the accent color of the billing
    | portal. Provide the path to an SVG logo if you would like to display
    | your brand mark in the portal header.
    |
    | The portal follows the customer's system appearance, light or dark.
    | If your logo would be lost on a dark header, provide "logo_dark" as
    | well and it is shown in dark mode instead.
    |
    | "display" chooses what the header shows: "both" the logo and your
    | application's name, "logo" the logo alone, or "name" the name alone.
    | Without a logo the name is shown whatever it says, so the header is
    | never left empty.
    |
    */

    'brand' => [
        'color' => env('BILLKIT_BRAND_COLOR', '#10b981'),
        'logo' => env('BILLKIT_BRAND_LOGO'),
        'logo_dark' => env('BILLKIT_BRAND_LOGO_DARK'),
        'display' => env('BILLKIT_BRAND_DISPLAY', 'both'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Links & Policy Documents
    |--------------------------------------------------------------------------
    |
    | These values are exposed to the billing portal for use in navigation
    | and footer links. You may set "terms_url" or "privacy_url" to the URL
    | of your terms of service and privacy policy documents.
    |
    */

    'dashboard_url' => env('BILLKIT_DASHBOARD_URL', '/dashboard'),

    'terms_url' => env('BILLKIT_TERMS_URL'),

    'privacy_url' => env('BILLKIT_PRIVACY_URL'),

    /*
    |--------------------------------------------------------------------------
    | Billables
    |--------------------------------------------------------------------------
    |
    | Here you may define the "billable" models that will be able to receive
    | subscriptions. A billable is typically a User or a Team.
    |
    | This section is plain data so that it survives "php artisan
    | config:cache". Anything that needs a closure — resolving the billable
    | from a request, authorizing access to it, vetoing a plan — is
    | registered in a service provider instead. See the published
    | App\Providers\BillKitServiceProvider.
    |
    | Each billable may be configured with:
    |
    |   model            - The Eloquent model that will be billed. It must
    |                      use the BillKit\HasBilling trait and implement the
    |                      BillKit\Contracts\Billable interface.
    |   dashboard_url    - Where the portal sends the customer when done.
    |   seat_name        - The label used when billing per seat.
    |   charge_per_seat  - Determine if the plans support per-seat billing.
    |   max_seats        - The most seats a subscription may be billed for.
    |                      Paddle caps each price's quantity at 100 unless
    |                      the price allows more, so raise both together.
    |   allow_trials     - Whether the plans' free trials are offered. Set it
    |                      to false to bill every customer from the first day,
    |                      whatever trial prices the plans name.
    |   plans            - The subscription plans offered to this billable.
    |
    | A plan may set "per_seat" to true or false to be billed per seat, or
    | not, whatever the billable's charge_per_seat says.
    |
    | A plan may offer a free trial by naming a second Paddle price per
    | interval, "monthly_trial_id" or "yearly_trial_id": the same price with
    | a trial period on it. BillKit sells it only to a billable that has
    | never subscribed before, and the regular price to everyone else, so
    | the regular "monthly_id" and "yearly_id" prices must not carry a
    | trial themselves.
    |
    | Paddle price IDs differ between sandbox and production, so read them
    | from the environment rather than hard coding them here. A plan whose
    | price IDs are not set is not offered, so the plans below stay hidden
    | until you have created their prices in Paddle.
    |
    | By default a billable is resolved as the authenticated user, and a
    | request may only reach the billable its own resolver returns. Billing
    | a User needs nothing more than that.
    |
    */

    'billables' => [
        'user' => [
            'model' => User::class,
            'dashboard_url' => '/dashboard',
            'seat_name' => 'seat',
            'charge_per_seat' => false,
            'max_seats' => 100,
            'allow_trials' => true,
            'plans' => [
                [
                    'name' => 'Starter',
                    'short_description' => 'For individuals and side projects.',
                    'monthly_id' => env('BILLKIT_STARTER_MONTHLY'),
                    'monthly_trial_id' => env('BILLKIT_STARTER_MONTHLY_TRIAL'),
                    'yearly_id' => env('BILLKIT_STARTER_YEARLY'),
                    'yearly_trial_id' => env('BILLKIT_STARTER_YEARLY_TRIAL'),
                    'features' => [
                        '3 projects',
                        '5 GB storage',
                        'Community support',
                        '-- Custom domains',
                        '-- Team roles and permissions',
                    ],
                    'monthly_incentive' => null,
                    'yearly_incentive' => 'Save 2 months',
                    'options' => [],
                    'archived' => false,
                ],
                [
                    'name' => 'Pro',
                    'short_description' => 'For growing teams that ship every week.',
                    'monthly_id' => env('BILLKIT_PRO_MONTHLY'),
                    'monthly_trial_id' => env('BILLKIT_PRO_MONTHLY_TRIAL'),
                    'yearly_id' => env('BILLKIT_PRO_YEARLY'),
                    'yearly_trial_id' => env('BILLKIT_PRO_YEARLY_TRIAL'),
                    'features' => [
                        'Unlimited projects',
                        '100 GB storage',
                        'Custom domains',
                        'Team roles and permissions',
                        'Email support',
                        '-- SAML single sign-on',
                    ],
                    'monthly_incentive' => null,
                    'yearly_incentive' => 'Save 2 months',
                    'options' => [],
                    'archived' => false,
                ],
                [
                    'name' => 'Business',
                    'short_description' => 'For organizations that need control and compliance.',
                    'monthly_id' => env('BILLKIT_BUSINESS_MONTHLY'),
                    'monthly_trial_id' => env('BILLKIT_BUSINESS_MONTHLY_TRIAL'),
                    'yearly_id' => env('BILLKIT_BUSINESS_YEARLY'),
                    'yearly_trial_id' => env('BILLKIT_BUSINESS_YEARLY_TRIAL'),
                    'features' => [
                        'Everything in Pro',
                        '1 TB storage',
                        'SAML single sign-on',
                        'Audit logs',
                        'Priority support with a 4-hour response time',
                    ],
                    'monthly_incentive' => null,
                    'yearly_incentive' => 'Save 2 months',
                    'options' => [],
                    'archived' => false,
                ],
            ],
        ],
    ],

];
