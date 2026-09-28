<?php

use BillKit\BillKit;
use BillKit\Contracts\Services\SubscriptionService;
use BillKit\Enums\BillingInterval;
use BillKit\Exceptions\BillingException;

/**
 * Seats are only billed where the billable is configured to charge per
 * seat. Anywhere else a subscription is for one, whatever the request says.
 */
it('refuses seats for a billable that is not billed per seat', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 3,
    ])->assertStatus(422)->assertJsonValidationErrors(['seats' => 'Seats can only be chosen when billing per seat.']);
});

it('refuses a seat change for a billable that is not billed per seat', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $this->createSubscription($user);

    $this->actingAs($user)->putJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter', 'interval' => 'monthly', 'seats' => 3,
    ])->assertStatus(422)->assertJsonValidationErrors('seats');
});

it('still accepts the single seat every subscription has', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 1,
    ])->assertOk()->assertJsonPath('checkout.items.0.quantity', 1);
});

it('never checks out more than one of a plan that is not billed per seat', function () {
    $this->billPerSeat(false);

    $user = $this->createBillableUser();

    $offering = BillKit::billable('user')->plans()->find(BillingInterval::Monthly, 'Pro');

    expect(fn () => app(SubscriptionService::class)->subscribe($user, $offering, 3))
        ->toThrow(BillingException::class, 'Seats can only be chosen when billing per seat.');
});

it('checks out the seats a per-seat billable asks for', function () {
    $this->billPerSeat();

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 3,
    ])->assertOk()->assertJsonPath('checkout.items.0.quantity', 3);
});

/**
 * Hand Cashier a subscription webhook, as Paddle would send it.
 */
function paddleSubscriptionEvent(string $event, string $customerId, int $quantity, string $status = 'active'): void
{
    app(Laravel\Paddle\Http\Controllers\WebhookController::class)(Illuminate\Http\Request::create('/paddle/webhook', 'POST', [
        'event_type' => $event,
        'data' => [
            'id' => 'sub_seats',
            'customer_id' => $customerId,
            'status' => $status,
            'custom_data' => ['subscription_type' => 'default'],
            'next_billed_at' => now()->addMonth()->toRfc3339String(),
            'paused_at' => null,
            'canceled_at' => null,
            'scheduled_change' => null,
            'items' => [[
                'status' => 'active',
                'quantity' => $quantity,
                'price' => ['id' => 'pri_pro_monthly', 'product_id' => 'pro_test'],
            ]],
        ],
    ]));
}

it('shows the seats the customer paid for, not the ones they first asked for', function () {
    $this->billPerSeat();

    $user = $this->createBillableUser();

    // They ask for four in the portal...
    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 4,
    ])->assertOk()->assertJsonPath('checkout.items.0.quantity', 4);

    // ...then turn it down to one in Paddle's checkout, and pay for one.
    paddleSubscriptionEvent('subscription.created', $user->fresh()->paddleId(), 1);

    // A fresh user, as each real request loads: the one above has already
    // looked up its subscriptions, and would answer from before the webhook.
    $payload = portalPayload($this->actingAs($user->fresh())->get('/billing')->assertOk());

    // The subscription is seen — so the one is Paddle's, not a fallback.
    expect($payload['currentPlan']['name'])->toBe('Pro')
        ->and($payload['seat']['count'])->toBe(1)
        ->and($user->fresh()->seatCount())->toBe(1);
});

it('follows a seat change Paddle reports later', function () {
    $this->billPerSeat();

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 4,
    ])->assertOk();

    paddleSubscriptionEvent('subscription.created', $user->fresh()->paddleId(), 4);

    expect(portalPayload($this->actingAs($user->fresh())->get('/billing'))['seat']['count'])->toBe(4);

    // Changed at Paddle — from its dashboard, say — and reported by webhook.
    paddleSubscriptionEvent('subscription.updated', $user->fresh()->paddleId(), 3);

    expect(portalPayload($this->actingAs($user->fresh())->get('/billing'))['seat']['count'])->toBe(3);
});

/**
 * One billable, two ways of billing: flat by default, but Pro per seat.
 */
function proBilledPerSeat(): void
{
    config()->set('billkit.billables.user.charge_per_seat', false);
    config()->set('billkit.billables.user.plans.1.per_seat', true);

    app()->forgetInstance(BillKit\Billables\BillableRegistry::class);
}

it('bills seats on a plan that says it is per seat', function () {
    proBilledPerSeat();

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Pro', 'interval' => 'monthly', 'seats' => 3,
    ])->assertOk()->assertJsonPath('checkout.items.0.quantity', 3);
});

it('refuses seats on a plan beside it that is not', function () {
    proBilledPerSeat();

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter', 'interval' => 'monthly', 'seats' => 3,
    ])->assertStatus(422)->assertJsonValidationErrors('seats');

    $offering = BillKit::billable('user')->plans()->find(BillingInterval::Monthly, 'Starter');

    expect(fn () => app(SubscriptionService::class)->subscribe($user, $offering, 3))
        ->toThrow(BillingException::class);
});

it('lets a plan opt out of per-seat billing its billable has on', function () {
    $this->billPerSeat();
    config()->set('billkit.billables.user.plans.0.per_seat', false);
    app()->forgetInstance(BillKit\Billables\BillableRegistry::class);

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/'.BillKit::path().'/subscription', [
        'plan' => 'Starter', 'interval' => 'monthly', 'seats' => 3,
    ])->assertStatus(422)->assertJsonValidationErrors('seats');
});

it('tells the portal which plans are billed per seat', function () {
    proBilledPerSeat();

    $user = $this->createBillableUser();

    $cards = collect(portalPayload($this->actingAs($user)->get('/billing'))['plans']['monthly'])
        ->mapWithKeys(fn ($card) => [$card['name'] => $card['perSeat']]);

    expect($cards->all())->toBe(['Starter' => false, 'Pro' => true]);
});

it('manages seats for a subscriber whose plan is billed per seat, and not otherwise', function () {
    proBilledPerSeat();

    $onPro = $this->createBillableUser();
    $this->createSubscription($onPro, 'pri_pro_monthly');

    $onStarter = $this->createBillableUser(['email' => 'starter@example.com']);
    $this->createSubscription($onStarter, overrides: ['paddle_id' => 'sub_starter']);

    expect(portalPayload($this->actingAs($onPro)->get('/billing'))['seat']['enabled'])->toBeTrue()
        ->and(portalPayload($this->actingAs($onStarter->fresh())->get('/billing'))['seat']['enabled'])->toBeFalse();
});
