<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Payable\Payable;

class PayableServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Payable::billable(User::class)
            ->checkPlanEligibility(function ($billable, $plan) {
                // Throw a ValidationException to prevent a specific billable
                // from subscribing to (or switching to) a specific plan.
                //
                // if ($plan->name === 'Pro' && $billable->isTrialAccount()) {
                //     throw ValidationException::withMessages([
                //         'plan' => 'Your team is not eligible for this plan.',
                //     ]);
                // }
            });
    }
}
