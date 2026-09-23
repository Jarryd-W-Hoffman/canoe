<?php

namespace Payable;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;
use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Events\TransactionCompleted;
use Payable\Actions\GenerateCheckoutSession;
use Payable\Billables\BillableRegistry;
use Payable\Console\InstallCommand;
use Payable\Contracts\Actions\GeneratesCheckoutSessions;
use Payable\Http\Middleware\VerifyBillableIsSubscribed;
use Payable\Listeners\SubscriptionCreatedListener;
use Payable\Listeners\TransactionCompletedListener;
use Payable\Paddle\CachingPaddleGateway;
use Payable\Paddle\CashierPaddleGateway;
use Payable\Paddle\PaddleGateway;

class PayableServiceProvider extends ServiceProvider
{
    /**
     * Register Payable services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/payable.php', 'payable');

        $this->app->singleton(BillableRegistry::class);

        $this->app->alias(BillableRegistry::class, 'payable');

        $this->app->bind(GeneratesCheckoutSessions::class, GenerateCheckoutSession::class);

        $this->registerPaddleGateway();
    }

    /**
     * Bootstrap Payable services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'payable');

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $this->registerCommands();

        $this->registerMiddleware();

        $this->registerEvents();

        $this->registerPublishing();
    }

    /**
     * Bind the gateway Payable reaches Paddle through, wrapping it in the
     * caching decorator when the application has asked for one.
     */
    protected function registerPaddleGateway(): void
    {
        $this->app->singleton(PaddleGateway::class, function ($app) {
            $gateway = $app->make(CashierPaddleGateway::class);

            if (($seconds = Payable::cacheSeconds()) < 1) {
                return $gateway;
            }

            return new CachingPaddleGateway(
                $gateway,
                $app->make(CacheFactory::class)->store(Payable::cacheStore()),
                $seconds,
            );
        });
    }

    /**
     * Register the Payable middleware aliases.
     */
    protected function registerMiddleware(): void
    {
        $this->app['router']->aliasMiddleware('subscribed', VerifyBillableIsSubscribed::class);
    }

    /**
     * Register the Payable event listeners.
     */
    protected function registerEvents(): void
    {
        $this->app['events']->listen(SubscriptionCreated::class, SubscriptionCreatedListener::class);

        $this->app['events']->listen(TransactionCompleted::class, TransactionCompletedListener::class);
    }

    /**
     * Register the Payable install command.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }
    }

    /**
     * Register the package's publishable resources.
     */
    protected function registerPublishing(): void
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
