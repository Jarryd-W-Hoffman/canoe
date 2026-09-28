<?php

namespace BillKit\Services;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\CustomerRepository;
use BillKit\Contracts\Services\CheckoutService as CheckoutServiceContract;
use BillKit\Exceptions\BillingException;
use BillKit\Paddle\PaddleGateway;
use BillKit\Plans\PlanOffering;
use Illuminate\Support\Carbon;
use Laravel\Paddle\Subscription;

class CheckoutService implements CheckoutServiceContract
{
    public function __construct(
        protected CustomerRepository $customers,
        protected PaddleGateway $paddle,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function sessionFor(Billable $billable, PlanOffering $offering, int $seats = 1, bool $withTrial = false): array
    {
        // The Paddle customer is created at first checkout, not at sign-up,
        // so signing up never depends on Paddle.
        $customer = $this->customers->for($billable) ?? $this->paddle->createCustomer($billable);

        return [
            'checkout' => (object) [
                'settings' => (object) array_filter([
                    'displayMode' => 'overlay',
                    'frameTarget' => 'checkout-container',
                    'frameInitialHeight' => '450',
                    'frameStyle' => 'width: 100%; min-width: 312px; background-color: transparent; border: none;',
                    'locale' => BillKit::checkoutLocale(),
                    'allowLogout' => false,
                ], fn ($value) => $value !== null),
                'customer' => (object) [
                    'id' => $customer->paddle_id,
                ],
                'items' => [
                    (object) [
                        'priceId' => $offering->checkoutPriceId($withTrial),
                        'quantity' => max(1, $seats),
                    ],
                ],
                'customData' => (object) [
                    'subscription_type' => Subscription::DEFAULT_TYPE,
                ],
            ],
        ];
    }

    /**
     * @throws BillingException
     */
    public function recordPending(Billable $billable, string $checkoutId): void
    {
        if (! $this->customers->exists($billable)) {
            throw BillingException::withoutBillingProfile();
        }

        // Paddle's webhook can beat the browser here: the subscription is
        // already in place by the time the overlay closes and the portal
        // reports the checkout. Recording a wait now would be a wait for
        // something that has already happened, and nothing would clear it.
        if ($billable->subscribed()) {
            return;
        }

        $this->customers->setPendingCheckout($billable, $checkoutId);
    }

    public function clearPending(Billable $billable): void
    {
        $this->customers->setPendingCheckout($billable, null);
    }

    /**
     * The checkout the billable is waiting on, if it is still worth waiting.
     *
     * The wait ends when the subscription turns up, or when it is clear it
     * never will. Paddle confirms a checkout by webhook, and a webhook that
     * is lost would otherwise leave the customer watching a spinner forever,
     * so the wait also expires on its own.
     */
    public function pendingFor(Billable $billable): ?string
    {
        // Whatever the customer was waiting for has arrived.
        if ($billable->subscribed()) {
            return null;
        }

        $customer = $this->customers->for($billable);

        $checkoutId = $customer?->pending_checkout_id;

        if (! $checkoutId) {
            return null;
        }

        $ttl = BillKit::pendingCheckoutTtl();

        if ($ttl < 1) {
            return $checkoutId;
        }

        $startedAt = $customer->pending_checkout_at;

        // A wait recorded before this column existed is, by definition, old.
        if (! $startedAt) {
            return null;
        }

        return Carbon::parse($startedAt)->addSeconds($ttl)->isFuture()
            ? $checkoutId
            : null;
    }
}
