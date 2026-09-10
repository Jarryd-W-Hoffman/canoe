<?php

namespace Payable;

use Illuminate\Support\ServiceProvider;
use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Events\TransactionCompleted;
use Payable\Actions\GenerateCheckoutSession;
use Payable\Console\InstallCommand;
use Payable\Contracts\Actions\GeneratesCheckoutSessions;
use Payable\Http\Middleware\VerifyBillableIsSubscribed;
use Payable\Listeners\SubscriptionCreatedListener;
use Payable\Listeners\TransactionCompletedListener;

class PayableServiceProvider extends ServiceProvider
{
    /**
     * Register Payable services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/payable.php', 'payable');

        $this->app->singleton('payable', function ($app) {
            return new PayableManager;
        });

        $this->app->bind(GeneratesCheckoutSessions::class, GenerateCheckoutSession::class);
    }

    /**
     * Bootstrap Payable services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'payable');

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $this->registerCommands();

        $this->registerMiddleware();

        $this->registerEvents();

        $this->registerPublishing();
    }

    /**
     * Register the Payable middleware aliases.
     *
     * @return void
     */
    protected function registerMiddleware()
    {
        $this->app['router']->aliasMiddleware('subscribed', VerifyBillableIsSubscribed::class);
    }

    /**
     * Register the Payable event listeners.
     *
     * @return void
     */
    protected function registerEvents()
    {
        $this->app['events']->listen(
            SubscriptionCreated::class,
            SubscriptionCreatedListener::class,
        );

        $this->app['events']->listen(
            TransactionCompleted::class,
            TransactionCompletedListener::class,
        );
    }

    /**
     * Register the Payable install command.
     *
     * @return void
     */
    protected function registerCommands()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }
    }

    /**
     * Register the package's publishable resources.
     *
     * @return void
     */
    protected function registerPublishing()
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/payable.php' => config_path('payable.php'),
        ], 'payable-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'payable-migrations');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/payable'),
        ], 'payable-views');

        $this->publishes([
            __DIR__.'/../public/vendor/payable' => public_path('vendor/payable'),
        ], 'payable-assets');

        $this->publishes([
            __DIR__.'/../stubs' => base_path('stubs/payable'),
        ], 'payable-stubs');
    }
}
