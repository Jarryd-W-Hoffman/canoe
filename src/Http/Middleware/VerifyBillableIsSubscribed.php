<?php

namespace Payable\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Payable\Contracts\Services\SubscriptionService;
use Payable\Payable;
use RuntimeException;

class VerifyBillableIsSubscribed
{
    public function __construct(
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * Handle an incoming request.
     *
     * The billable type may be named on the middleware ("subscribed:team")
     * so applications that bill more than one type of model can guard each
     * one against its own subscription.
     *
     * @param  string|null  $type
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $type = null)
    {
        $configuration = Payable::billable($type);

        if (is_null($configuration)) {
            throw new RuntimeException(
                'The [subscribed] middleware was given the unknown billable type ['.$type.'].'
            );
        }

        $billable = $configuration->resolve($request);

        if (! $billable || ! $this->subscriptions->isSubscribed($billable)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'You are not subscribed.'], 402)
                : redirect()->guest(Payable::pathUrl());
        }

        return $next($request);
    }
}
