<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Payable\Contracts\Billable;
use Payable\Payable;
use Payable\Plans\PlanOffering;

/**
 * Billing behaviour that cannot live in config/payable.php.
 *
 * The config file is plain data so that it survives config:cache. Anything
 * that needs a closure is registered here instead.
 */
class PayableServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureUserBilling();
    }

    /**
     * Billing a User needs nothing here by default: the billable is the
     * authenticated user, and a request may only reach its own billable.
     */
    protected function configureUserBilling(): void
    {
        Payable::billable(User::class)
            ->checkPlanEligibility(function (Billable $billable, PlanOffering $offering) {
                // Throw a ValidationException to stop a specific billable from
                // subscribing to, or switching to, a specific plan.
                //
                // if ($offering->name() === 'Pro' && $billable->isTrialAccount()) {
                //     throw ValidationException::withMessages([
                //         'plan' => 'Your team is not eligible for this plan.',
                //     ]);
                // }
            });
    }

    /**
     * Billing something other than the acting user — a Team, say — is where
     * the callbacks earn their keep. Add the model to config/payable.php,
     * then teach Payable how to find it and who may reach it:
     *
     * Payable::billable(Team::class)
     *     ->resolveUsing(fn (Request $request) =>
     *         $request->user()?->currentTeam ?? $request->route('team'))
     *     ->authorizeUsing(fn (Request $request, Billable $team) =>
     *         $request->user()?->belongsToTeam($team) ?? false);
     */
}
