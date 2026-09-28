<?php

use BillKit\Tests\Team;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An application billing more than one type of model serves each one its
 * own portal. Everything that portal does must act on the billable it is
 * showing, not on whichever billable happens to be configured first.
 */
beforeEach(function () {
    Schema::create('teams', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->foreignId('owner_id');
        $table->timestamps();
    });

    config()->set('billkit.billables.team', [
        'model' => Team::class,
        'resolver' => fn ($request) => Team::query()->where('owner_id', $request->user()->getKey())->first(),
        'authorize' => fn ($request, $team) => $request->user()?->getKey() === $team->owner_id,
        'charge_per_seat' => true,
        'plans' => config('billkit.billables.user.plans'),
    ]);

    $this->user = $this->createBillableUser();

    $this->team = Team::create(['name' => 'Acme', 'owner_id' => $this->user->getKey()]);

    $this->teamUrl = '/billing/team/'.$this->team->getKey();
});

function subscribeTeam(Team $team, array $overrides = [])
{
    return test()->createSubscription($team, overrides: array_merge([
        'billable_type' => Team::class,
        'billable_id' => $team->getKey(),
        'paddle_id' => 'sub_team',
    ], $overrides));
}

it('hands the team portal urls that act on the team', function () {
    $routes = portalPayload($this->actingAs($this->user)->get($this->teamUrl))['routes'];

    expect($routes)->toBe([
        'status' => url($this->teamUrl.'/status'),
        'subscribe' => url($this->teamUrl.'/subscription'),
        'changePlan' => url($this->teamUrl.'/subscription'),
        'cancel' => url($this->teamUrl.'/subscription/cancel'),
        'pause' => url($this->teamUrl.'/subscription/pause'),
        'resume' => url($this->teamUrl.'/subscription/resume'),
        'paymentMethod' => url($this->teamUrl.'/subscription/payment-method'),
        'pendingCheckout' => url($this->teamUrl.'/pending-checkout'),
    ]);
});

it('hands the default portal urls that act on the billable it shows', function () {
    $routes = portalPayload($this->actingAs($this->user)->get('/billing'))['routes'];

    expect($routes['subscribe'])->toBe(url('/billing/user/'.$this->user->getKey().'/subscription'));
});

it('opens the checkout for the team rather than the user', function () {
    $this->actingAs($this->user)->postJson($this->teamUrl.'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
        'seats' => 3,
    ])
        ->assertOk()
        ->assertJsonPath('checkout.customer.id', $this->team->fresh()->paddleId())
        ->assertJsonPath('checkout.items.0.quantity', 3);

    expect($this->team->fresh()->paddleId())->not->toBe($this->user->fresh()->paddleId());
});

it('refuses to sell the team a second subscription even when the user has none', function () {
    subscribeTeam($this->team);

    $this->actingAs($this->user)->postJson($this->teamUrl.'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])
        ->assertStatus(409)
        ->assertJsonPath('message', 'You are already subscribed.');
});

it('changes the team plan', function () {
    subscribeTeam($this->team);

    $this->actingAs($this->user)->putJson($this->teamUrl.'/subscription', [
        'plan' => 'Pro',
        'interval' => 'monthly',
    ])->assertOk();

    expect($this->team->fresh()->currentPriceId())->toBe('pri_pro_monthly');
});

it('cancels and resumes the team subscription and leaves the user alone', function () {
    $userSubscription = $this->createSubscription($this->user, overrides: ['paddle_id' => 'sub_user']);

    $teamSubscription = subscribeTeam($this->team);

    $this->actingAs($this->user)->putJson($this->teamUrl.'/subscription/cancel')->assertOk();

    expect($teamSubscription->fresh()->onGracePeriod())->toBeTrue()
        ->and($userSubscription->fresh()->onGracePeriod())->toBeFalse();

    $this->actingAs($this->user)->putJson($this->teamUrl.'/subscription/resume')->assertOk();

    expect($teamSubscription->fresh()->onGracePeriod())->toBeFalse();
});

it('updates the team payment method', function () {
    subscribeTeam($this->team);

    // The user has no subscription, so this only succeeds against the team.
    $this->actingAs($this->user)->putJson($this->teamUrl.'/subscription/payment-method')
        ->assertOk()
        ->assertJsonPath('checkout.transactionId', 'txn_update_payment_method');
});

it('records and reports the pending checkout against the team', function () {
    $this->createCustomer($this->team);

    $this->actingAs($this->user)->postJson($this->teamUrl.'/pending-checkout', [
        'checkout_id' => 'chk_team',
    ])->assertOk();

    expect($this->team->fresh()->pendingCheckoutId())->toBe('chk_team')
        ->and($this->user->fresh()->pendingCheckoutId())->toBeNull();

    $this->actingAs($this->user)->getJson($this->teamUrl.'/status')
        ->assertOk()
        ->assertJson(['pending' => true, 'subscribed' => false]);
});

it('keeps another user out of the team endpoints', function () {
    subscribeTeam($this->team);

    $intruder = $this->createBillableUser(['email' => 'intruder@example.com']);

    $this->actingAs($intruder)->putJson($this->teamUrl.'/subscription/cancel')->assertForbidden();

    $this->actingAs($intruder)->postJson($this->teamUrl.'/pending-checkout', [
        'checkout_id' => 'chk_intruder',
    ])->assertForbidden();

    $this->actingAs($intruder)->getJson($this->teamUrl.'/status')->assertForbidden();
});

it('returns a 404 for an unknown billable type on the scoped endpoints', function () {
    $this->actingAs($this->user)->getJson('/billing/nonexistent/1/status')->assertNotFound();
});
