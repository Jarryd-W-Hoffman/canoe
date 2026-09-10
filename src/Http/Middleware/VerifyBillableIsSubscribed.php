<?php

namespace Payable\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Payable\Payable;

class VerifyBillableIsSubscribed
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $ability
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $ability = 'subscribed')
    {
        $configuration = Payable::billable(Payable::defaultBillableType());

        $billable = $configuration ? $configuration->resolve($request) : null;

        if (! $billable || ! $this->satisfies($billable, $ability)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'You are not subscribed.'], 402)
                : redirect()->guest(Payable::pathUrl());
        }

        return $next($request);
    }

    /**
     * Determine if the billable satisfies the given ability.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  string  $ability
     * @return bool
     */
    protected function satisfies($billable, $ability)
    {
        if (! method_exists($billable, $ability)) {
            return false;
        }

        return $billable->{$ability}();
    }
}