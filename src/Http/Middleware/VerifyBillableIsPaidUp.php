<?php

namespace BillKit\Http\Middleware;

/**
 * Lets a request through only for a billable whose payments are up to date.
 *
 * The strict form of the "subscribed" middleware, registered as
 * "subscribed.strict": a past-due billable is turned away to fix its
 * payment method even when the application lets past-due billables keep
 * access elsewhere. It suits what costs the most to give away — premium
 * features, or anything with a real cost per use.
 */
class VerifyBillableIsPaidUp extends VerifyBillableIsSubscribed
{
    protected bool $strict = true;
}
