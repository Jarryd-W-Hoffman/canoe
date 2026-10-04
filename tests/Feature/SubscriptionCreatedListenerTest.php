<?php

use Illuminate\Support\Facades\Event;
use Laravel\Paddle\Events\SubscriptionCreated;

it('clears the pending checkout id when a subscription is created', function () {
    $user = $this->createBillableUser();

    $this->createCustomer($user)->forceFill(['pending_checkout_id' => 'chk_123'])->save();

    $subscription = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $subscription, []));

    expect($user->customer->fresh()->pending_checkout_id)->toBeNull();
});

it('cancels sibling active subscriptions when a new one is created', function () {
    $user = $this->createBillableUser();

    $sibling = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_sibling']);

    $created = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $created, []));

    expect($sibling->fresh()->onGracePeriod())->toBeTrue()
        ->and($sibling->fresh()->ends_at)->not->toBeNull();
});

it('settles on the queue, with retries, rather than inside the webhook', function () {
    Illuminate\Support\Facades\Queue::fake();

    $user = $this->createBillableUser();

    $created = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $created, []));

    Illuminate\Support\Facades\Queue::assertPushed(
        Illuminate\Events\CallQueuedListener::class,
        fn ($job) => $job->class === BillKit\Listeners\SubscriptionCreatedListener::class && $job->tries === 5,
    );
});

it('does not swallow a failure to cancel the old subscription', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_sibling']);

    $created = $this->createSubscription($user, 'pri_pro_monthly', ['paddle_id' => 'sub_new']);

    $this->fakePaddleWith([
        'sandbox-api.paddle.com/subscriptions/sub_sibling/cancel' => Illuminate\Support\Facades\Http::response(
            ['error' => ['type' => 'api_error', 'code' => 'internal_error', 'detail' => 'Paddle fell over.']], 500,
        ),
    ]);

    // Thrown, it is reported and the queued listener retries; swallowed, the
    // customer would be billed for both subscriptions.
    expect(fn () => Event::dispatch(new SubscriptionCreated($user, $created, [])))
        ->toThrow(Laravel\Paddle\Exceptions\PaddleException::class);
});

it('leaves a subscription an earlier attempt already scheduled to cancel', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_starter_monthly', [
        'paddle_id' => 'sub_sibling',
        'ends_at' => now()->addDays(20),
    ]);

    $created = $this->createSubscription($user, 'pri_pro_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $created, []));

    Illuminate\Support\Facades\Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sub_sibling/cancel'));
});

it('leaves subscriptions of another type alone when a new one is created', function () {
    $user = $this->createBillableUser();

    $addon = $this->createSubscription($user, 'pri_addon_monthly', ['paddle_id' => 'sub_addon', 'type' => 'addon']);

    $created = $this->createSubscription($user, 'pri_pro_monthly', ['paddle_id' => 'sub_new']);

    Event::dispatch(new SubscriptionCreated($user, $created, []));

    Illuminate\Support\Facades\Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sub_addon/cancel'));

    expect($addon->fresh()->ends_at)->toBeNull();
});

it('does not settle onto a subscription BillKit did not sell', function () {
    $user = $this->createBillableUser();

    $this->createCustomer($user)->forceFill(['pending_checkout_id' => 'chk_123'])->save();

    $plan = $this->createSubscription($user, 'pri_starter_monthly', ['paddle_id' => 'sub_plan']);

    $addon = $this->createSubscription($user, 'pri_addon_monthly', ['paddle_id' => 'sub_addon', 'type' => 'addon']);

    Event::dispatch(new SubscriptionCreated($user, $addon, []));

    Illuminate\Support\Facades\Http::assertNotSent(fn ($request) => str_contains($request->url(), '/cancel'));

    expect($plan->fresh()->ends_at)->toBeNull()
        ->and($user->customer->fresh()->pending_checkout_id)->toBe('chk_123');
});
