<?php

use BillKit\Tests\Team;
use BillKit\Tests\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

it('denies access to another billable when no authorize callback is configured', function () {
    config()->set('billkit.billables.user.authorize', null);

    $owner = $this->createBillableUser();

    $other = $this->createBillableUser(['email' => 'other@example.com']);

    $this->actingAs($owner)
        ->get('/billing/user/'.$other->getKey())
        ->assertForbidden();
});

it('still allows a billable to reach its own portal without an authorize callback', function () {
    config()->set('billkit.billables.user.authorize', null);

    $user = $this->createBillableUser();

    $this->actingAs($user)
        ->get('/billing/user/'.$user->getKey())
        ->assertOk();
});

it('denies invoice downloads for another billable when no authorize callback is configured', function () {
    config()->set('billkit.billables.user.authorize', null);

    $owner = $this->createBillableUser();

    $other = $this->createBillableUser(['email' => 'other@example.com']);

    $this->actingAs($owner)
        ->get('/billing/user/'.$other->getKey().'/invoices/1/download')
        ->assertForbidden();
});

it('returns a 404 for an unknown billable type rather than falling back to the default', function () {
    $user = $this->createBillableUser();

    $this->actingAs($user)
        ->get('/billing/nonexistent/'.$user->getKey())
        ->assertNotFound();
});

it('checks the billable type named by the subscribed middleware', function () {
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
        'plans' => config('billkit.billables.user.plans'),
    ]);

    Route::middleware('subscribed:team')->get('/team-protected', fn () => 'ok');

    $user = $this->createBillableUser();

    $team = Team::create(['name' => 'Acme', 'owner_id' => $user->getKey()]);

    // The user is subscribed, but the team is not: the middleware must check the team.
    $this->createSubscription($user);

    // And it is the team's portal the user is sent to, not their own.
    $this->actingAs($user)->get('/team-protected')->assertRedirect('/billing/team/'.$team->getKey());

    $this->createSubscription($team, overrides: ['billable_type' => Team::class, 'billable_id' => $team->getKey(), 'paddle_id' => 'sub_team']);

    $this->actingAs($user)->get('/team-protected')->assertOk();
});
