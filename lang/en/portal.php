<?php

/*
|--------------------------------------------------------------------------
| Billing Portal
|--------------------------------------------------------------------------
|
| Everything the billing portal says to a customer. The portal is sent
| this whole group, merged over English, so a translation may leave out
| any line it has nothing to say for.
|
| A ":name" placeholder is replaced with a value the portal supplies. A
| line with a "|" chooses between its forms by count, with a form for
| each plural category the locale uses, in order: "zero", "one", "two",
| "few", "many" and "other". English uses "one" and "other".
|
| Every line about money makes a promise about when a customer is
| charged or loses access. Keep that promise in translation: a sentence
| that is vaguer is better than one that says something untrue.
|
*/

return [

    'title' => 'Billing',
    'intro' => 'Manage your subscription and payment information.',
    'return' => 'Return to application',
    'error' => 'Something went wrong.',
    'dismiss' => 'Dismiss',

    'intervals' => [
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
        'label' => 'Billing interval',
    ],

    // The interval as it follows a plan's name: "Pro (monthly)".
    'interval_names' => [
        'monthly' => 'monthly',
        'yearly' => 'yearly',
    ],

    // What a price is charged per: "$19.00 / month".
    'per' => [
        'monthly' => 'month',
        'yearly' => 'year',
    ],

    'current_plan' => [
        'heading' => 'Current plan',
        'activating' => 'Your subscription is being activated.',
        'not_subscribed' => 'You are not subscribed yet.',
        'next_payment' => 'Next payment: :amount :date',
        'last_payment' => 'Last payment: :amount :date',
        'account_credit' => 'Account credit: :amount',
        'account_credit_note' => 'Used toward your renewals and plan changes before your card is charged.',
        'seats' => ':count :seats',
        'loading_payments' => 'Loading your payments',
    ],

    // How account credit pays a renewal. Shown alone, a smaller amount due
    // reads as a cheaper or free plan, so the price and credit are spelled out.
    'credit' => [
        'covered' => 'Your :total renewal is covered by your account credit.',
        'partial' => ':total renewal, less :credit account credit.',
    ],

    'notices' => [
        'trial_ends' => 'Your free trial ends on :date.',
        'on_trial' => 'You are currently on a free trial.',
        'past_due' => 'Your most recent payment failed. Update your payment method to avoid losing access.',
        'paused' => 'Your subscription is paused. Resume it to start billing again and to make any changes to your plan.',
        'pauses_on' => 'Your subscription will pause on :date. Resume it to keep it running.',
        'set_to_pause' => 'Your subscription is set to pause. Resume it to keep it running.',
        'ends_on' => 'Your subscription has been canceled and will end on :date.',
        'canceled' => 'Your subscription has been canceled.',
        'confirming' => 'We are confirming your payment. Your subscription will appear here shortly.',
    ],

    'controls' => [
        'pause' => 'Pause subscription',
        'cancel' => 'Cancel subscription',
        'resume' => 'Resume subscription',
    ],

    'plans' => [
        'heading' => 'Choose your plan',
        'how_many' => 'How many :seats?',
        'per_seat_only' => 'Only plans priced per :seat are billed for each one.',
        'current' => 'Current',
        'price_unavailable' => 'Price unavailable',
        'per_unit' => '/ :per',
        'per_seat' => 'per :seat / :per',
        'total' => ':amount / :per for :count :seats',
        'not_included' => 'Not included:',
        'actions' => [
            'confirming' => 'Confirming payment',
            'current' => 'Current plan',
            'resume_to_change' => 'Resume to change plan',
            'update_payment_method' => 'Update payment method',
            'change' => 'Change plan',
            'subscribe' => 'Subscribe',
        ],
    ],

    // The line under "Choose your plan", describing how a switch is billed.
    'proration_summary' => [
        'prorated_immediately' => 'Switch plans at any time; we will prorate the difference.',
        'prorated_next_billing_period' => 'Switch plans at any time; the prorated difference is added to your next invoice.',
        'full_immediately' => "Switch plans at any time; the new plan's full price is charged when you switch.",
        'full_next_billing_period' => "Switch plans at any time; the new plan's full price is charged on your next invoice.",
        'do_not_bill' => 'Switch plans at any time; the new price applies from your next renewal.',
    ],

    'seats' => [
        'heading' => 'Manage seats',
        'intro' => 'You are billed for each :seat on your subscription.',
        'update' => 'Update seats',
        'group' => 'Number of :seats',
        'add' => 'Add one :seat',
        'remove' => 'Remove one :seat',
    ],

    'payment_method' => [
        'heading' => 'Payment method',
        'intro' => 'The payment method used to bill your subscription.',
        'current' => 'Your current payment method is :method.',
        'none' => 'You do not have a payment method on file yet. Add one to make sure future payments go through.',
        'update' => 'Update payment method',
        'add' => 'Add payment method',
        'loading' => 'Loading your payment method',
    ],

    'invoices' => [
        'heading' => 'Invoices',
        'loading' => 'Loading your invoices',
        'empty' => 'You do not have any invoices yet.',
        'invoice' => 'Invoice',
        'date' => 'Date',
        'amount' => 'Amount',
        'download' => 'Download',
        'upcoming' => 'Upcoming',
        'billing_period' => 'Billing period :start — :end',
        'scheduled' => 'Scheduled',
        'view' => 'View PDF',
    ],

    'pagination' => [
        'label' => 'Pagination',
        'showing' => 'Showing :from to :to of :total result|Showing :from to :to of :total results',
        'previous' => 'Previous page',
        'next' => 'Next page',
        'page' => 'Page :page',
    ],

    'footer' => [
        'note' => 'Manage your subscription from this page at any time.',
        'terms' => 'Terms of Service',
        'privacy' => 'Privacy Policy',
    ],

    'checkout' => [
        'failed' => 'Your payment could not be completed. Please try again.',
        'slow' => 'Checkout is taking longer than expected to load.',
    ],

    'dialogs' => [
        'keep_plan' => 'Keep plan',

        'cancel' => [
            'title' => 'Cancel subscription?',
            'title_trial' => 'Cancel your trial?',
            'confirm' => 'Cancel subscription',
            'at_period_end' => 'At period end',
            'now' => 'Cancel now',

            // What confirming a cancellation will do. A trial canceled at the
            // end of its period runs until the trial ends, not a paid period,
            // and a past-due subscription has no paid period to speak of.
            'immediately' => 'Your subscription and your access will end as soon as you confirm.',
            'immediately_trial' => 'Your free trial will end immediately and you will not be charged.',
            'trial_until' => 'Your free trial will continue until :date, and you will not be charged when it ends.',
            'trial_until_end' => 'Your free trial will continue until it ends, and you will not be charged when it does.',
            'past_due' => 'Your subscription will be canceled at the end of the current billing period.',
            'end_of_period' => 'You will keep access until the end of your current billing period, after which your subscription will be canceled.',

            // When the customer chooses when to cancel.
            'choice' => 'End it now and your access stops immediately, or let it run to the end of the period you have already paid for.',
            'choice_trial' => 'End your trial now, or keep it until :date. Either way, you will not be charged.',
            'choice_trial_until_end' => 'End your trial now, or keep it until it ends. Either way, you will not be charged.',
            'choice_past_due' => 'End your subscription now, or at the end of the current billing period.',
        ],

        // Pausing on the spot gives up the rest of the period already paid
        // for: Paddle credits nothing for it, and resuming bills a new one.
        'pause' => [
            'title' => 'Pause subscription?',
            'confirm' => 'Pause subscription',
            'keep' => 'Keep it running',
            'immediately' => 'Your subscription will pause straight away, and the rest of the period you have already paid for is not carried over.',
            'trial_end' => 'Your subscription will pause when your free trial ends.',
            'period_end' => 'Your subscription will pause at the end of your current billing period, which you have already paid for.',
            'after' => "You won't be billed while it's paused, and you can resume it here at any time.",
        ],

        // Paddle starts and bills a new period the moment a paused
        // subscription resumes, so the customer is told first.
        'resume' => [
            'title' => 'Resume subscription?',
            'confirm' => 'Resume and pay',
            'keep' => 'Stay paused',
            'message' => "Resuming starts a new billing period today, and you'll be charged for it straight away.",
        ],

        'change' => [
            'title' => 'Change your plan?',
            'confirm' => 'Change plan',
            'new_plan' => 'New plan: :plan (:interval)',
        ],
    ],

    // The warning in the confirmation before a plan change.
    'proration_notice' => [
        'prorated_immediately' => 'You will be charged a prorated amount immediately when you change plans.',
        'prorated_next_billing_period' => 'The prorated difference for the rest of this billing period will be added to your next invoice.',
        'full_immediately' => "You will be charged the new plan's full price immediately.",
        'full_next_billing_period' => "You will be charged the new plan's full price on your next invoice.",
        'do_not_bill' => 'You will not be charged for the change; the new price applies from your next renewal.',
    ],

];
