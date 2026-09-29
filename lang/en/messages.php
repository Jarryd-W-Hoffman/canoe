<?php

/*
|--------------------------------------------------------------------------
| Billing Messages
|--------------------------------------------------------------------------
|
| What BillKit's server says to a customer: why something they asked for
| cannot be done, why a guarded page turned them away, and the details
| it describes for the portal, such as their payment method.
|
*/

return [

    // A request the subscription is in no state for.
    'already_subscribed' => 'You are already subscribed.',
    'checkout_pending' => 'We are still confirming your last payment. Your subscription will appear shortly.',
    'not_subscribed' => 'You are not subscribed.',
    'nothing_to_cancel' => 'You do not have an active subscription to cancel.',
    'paused_cannot_cancel' => 'A paused subscription cannot be canceled at the end of its billing period.',
    'cancellation_timing_not_allowed' => 'That cancellation option is not available.',
    'nothing_to_resume' => 'There is nothing to resume: your subscription is running as normal.',
    'pausing_not_offered' => 'Pausing a subscription is not available.',
    'nothing_to_pause' => 'You do not have an active subscription to pause.',
    'already_paused' => 'Your subscription is already paused, or set to pause.',
    'past_due_cannot_pause' => 'Your last payment did not go through. Update your payment method before pausing.',
    'canceling_cannot_pause' => 'Your subscription is set to cancel. Resume it before pausing.',
    'seats_not_offered' => 'Seats can only be chosen when billing per seat.',
    'already_on_plan' => 'You are already subscribed to this plan.',
    'without_billing_profile' => 'You do not have a billing profile.',
    'invoice_not_available' => 'Your invoice is not available for download yet. Please try again shortly.',
    'payment_method_requires_subscription' => 'Payment methods can only be updated for active subscriptions.',
    'plan_not_available' => 'That plan is not available.',

    // Paddle did not answer. Each names only what did not happen.
    'paddle' => [
        'checkout' => 'Unable to start the checkout session.',
        'change_plan' => 'We are unable to update your plan right now.',
        'cancel' => 'We are unable to cancel your subscription right now.',
        'pause' => 'We are unable to pause your subscription right now.',
        'resume' => 'We are unable to resume your subscription right now.',
        'payment_method' => 'We are unable to update your payment method right now.',
    ],

    // Why a route guarded by the "subscribed" middleware turned them away.
    'guard' => [
        'past_due' => "Your last payment didn't go through. Update your payment method to keep using this.",
        'paused' => 'Your subscription is paused. Resume it to keep using this.',
        'not_subscribed' => 'You are not subscribed.',
    ],

    // The payment method on file, as it completes "Your current payment
    // method is ...". Brand and wallet names are not translated.
    'payment_method' => [
        'card' => 'a :brand credit card ending in :last4 that expires on :expiry',
        'unknown_card' => 'card',
        'paypal' => 'PayPal',
        'paypal_with_email' => 'PayPal (:email)',
        'korea_local' => 'a Korean payment method',
        'saved' => 'a saved payment method',
    ],

    // The free trial advertised on a plan card.
    'trial' => [
        'day' => ':count-day free trial',
        'week' => ':count-week free trial',
        'month' => ':count-month free trial',
    ],

];
