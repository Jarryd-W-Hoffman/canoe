<?php

use Canoe\Contracts\Billable;
use Canoe\Contracts\Repositories\BillableRepository;
use Canoe\Contracts\Repositories\CustomerRepository;
use Canoe\Contracts\Repositories\SubscriptionRepository;
use Canoe\Contracts\Repositories\TransactionRepository;
use Canoe\Contracts\Services\BillableResolver;
use Canoe\Contracts\Services\CheckoutService;
use Canoe\Contracts\Services\InvoiceService;
use Canoe\Contracts\Services\PaymentMethodService;
use Canoe\Contracts\Services\PortalService;
use Canoe\Contracts\Services\SubscriptionService;
use Canoe\Enums\CancellationTiming;
use Canoe\Plans\PlanOffering;
use Canoe\Repositories\EloquentBillableRepository;
use Canoe\Repositories\EloquentCustomerRepository;
use Canoe\Repositories\EloquentSubscriptionRepository;
use Canoe\Repositories\EloquentTransactionRepository;
use Canoe\Services;
use Laravel\Paddle\Subscription;

it('binds every service to its contract', function () {
    expect(app(SubscriptionService::class))->toBeInstanceOf(Services\SubscriptionService::class)
        ->and(app(CheckoutService::class))->toBeInstanceOf(Services\CheckoutService::class)
        ->and(app(PaymentMethodService::class))->toBeInstanceOf(Services\PaymentMethodService::class)
        ->and(app(PortalService::class))->toBeInstanceOf(Services\PortalService::class)
        ->and(app(InvoiceService::class))->toBeInstanceOf(Services\InvoiceService::class)
        ->and(app(BillableResolver::class))->toBeInstanceOf(Services\BillableResolver::class);
});

it('binds every repository to its contract', function () {
    expect(app(CustomerRepository::class))->toBeInstanceOf(EloquentCustomerRepository::class)
        ->and(app(BillableRepository::class))->toBeInstanceOf(EloquentBillableRepository::class)
        ->and(app(SubscriptionRepository::class))->toBeInstanceOf(EloquentSubscriptionRepository::class)
        ->and(app(TransactionRepository::class))->toBeInstanceOf(EloquentTransactionRepository::class);
});

it('lets an application swap in its own service implementation', function () {
    app()->instance(SubscriptionService::class, new class implements SubscriptionService
    {
        public function isSubscribed(Billable $billable): bool
        {
            return false;
        }

        public function isPastDue(Billable $billable): bool
        {
            return false;
        }

        public function isPaused(Billable $billable): bool
        {
            return false;
        }

        public function eligibleForTrial(Billable $billable): bool
        {
            return false;
        }

        public function subscribe(Billable $billable, PlanOffering $offering, int $seats = 1): array
        {
            return ['checkout' => 'swapped'];
        }

        public function changePlan(Billable $billable, PlanOffering $offering, ?int $seats = null): void {}

        public function cancel(Billable $billable, ?CancellationTiming $timing = null): void {}

        public function pause(Billable $billable): void {}

        public function resume(Billable $billable): void {}

        public function settleOnNewSubscription(Billable $billable, Subscription $subscription): void {}
    });

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/billing/subscription', [
        'plan' => 'Starter',
        'interval' => 'monthly',
    ])->assertOk()->assertJsonPath('checkout', 'swapped');
});

it('lets an application swap in its own repository implementation', function () {
    app()->instance(CustomerRepository::class, new class extends EloquentCustomerRepository
    {
        public function exists(Billable $billable): bool
        {
            return false;
        }
    });

    $user = $this->createBillableUser();

    $this->actingAs($user)->postJson('/billing/pending-checkout', ['checkout_id' => 'chk_test'])
        ->assertStatus(409)
        ->assertJsonPath('message', 'You do not have a billing profile.');
});
