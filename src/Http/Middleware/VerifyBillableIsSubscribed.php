<?php

namespace BillKit\Http\Middleware;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only for a billable that is paying.
 *
 * A billable whose renewal payment failed is past due: still subscribed,
 * while Paddle retries the payment, but not paid up. Whether it keeps
 * access meanwhile is the application's call (billkit.past_due_access);
 * either way the answer here is BillKit's own, not Cashier's global
 * $deactivatePastDue, so it cannot change behind the application's back.
 * A billable turned away is sent to its own portal with the reason, where
 * it can subscribe or fix its payment method.
 */
class VerifyBillableIsSubscribed
{
    /**
     * Whether a past-due billable is turned away even when the application
     * lets past-due billables keep access.
     */
    protected bool $strict = false;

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
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, ?string $type = null): Response
    {
        $configuration = BillKit::billable($type ?: null);

        if (is_null($configuration)) {
            throw new RuntimeException(
                'The [subscribed] middleware was given the unknown billable type ['.$type.'].'
            );
        }

        $billable = $configuration->resolve($request);

        if (! $billable) {
            return redirect()->guest(BillKit::pathUrl());
        }

        if ($this->subscriptions->isPastDue($billable)) {
            return $this->strict || ! BillKit::allowsPastDueAccess()
                ? $this->turnAway($request, $billable, 'past_due', "Your last payment didn't go through. Update your payment method to keep using this.")
                : $next($request);
        }

        if ($this->subscriptions->isPaused($billable)) {
            return $this->turnAway($request, $billable, 'paused', 'Your subscription is paused. Resume it to keep using this.');
        }

        if (! $this->subscriptions->isSubscribed($billable)) {
            return $this->turnAway($request, $billable, 'not_subscribed', 'You are not subscribed.');
        }

        return $next($request);
    }

    /**
     * Send the billable to its portal, or tell a JSON client why not.
     */
    protected function turnAway(Request $request, Billable $billable, string $reason, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'reason' => $reason], 402);
        }

        return redirect()
            ->guest(route(BillKit::portalRouteName(), [
                'type' => BillKit::guessBillableType($billable),
                'id' => $billable->getKey(),
            ]))
            ->with('billkit_error', $message);
    }
}
