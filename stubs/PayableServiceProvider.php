<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Payable\Contracts\Billable;
use Payable\Payable;
use Payable\Plans\PlanOffering;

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
}
