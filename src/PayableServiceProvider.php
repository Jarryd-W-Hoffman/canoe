<?php

namespace Payable;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Events\TransactionCompleted;
use Payable\Billables\BillableRegistry;
use Payable\Console\InstallCommand;
use Payable\Contracts\Repositories\BillableRepository;
use Payable\Contracts\Repositories\CustomerRepository;
use Payable\Contracts\Repositories\SubscriptionRepository;
use Payable\Contracts\Repositories\TransactionRepository;
use Payable\Contracts\Services\BillableResolver;
use Payable\Contracts\Services\CheckoutService;
use Payable\Contracts\Services\InvoiceService;
use Payable\Contracts\Services\PaymentMethodService;
use Payable\Contracts\Services\PortalService;
use Payable\Contracts\Services\SubscriptionService;
use Payable\Http\Middleware\VerifyBillableIsSubscribed;
use Payable\Listeners\SubscriptionCreatedListener;
use Payable\Listeners\TransactionCompletedListener;
use Payable\Paddle\CachingPaddleGateway;
use Payable\Paddle\CashierPaddleGateway;
use Payable\Paddle\PaddleGateway;
use Payable\Repositories\EloquentBillableRepository;
use Payable\Repositories\EloquentCustomerRepository;
use Payable\Repositories\EloquentSubscriptionRepository;
use Payable\Repositories\EloquentTransactionRepository;
use Payable\Services\BillableResolver as BillableResolverImplementation;
use Payable\Services\CheckoutService as CheckoutServiceImplementation;
use Payable\Services\InvoiceService as InvoiceServiceImplementation;
use Payable\Services\PaymentMethodService as PaymentMethodServiceImplementation;
use Payable\Services\PortalService as PortalServiceImplementation;
use Payable\Services\SubscriptionService as SubscriptionServiceImplementation;

class PayableServiceProvider extends ServiceProvider
{
    /**
     * Register Payable services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/payable.php', 'payable');

        $this->registerInertia();

        $this->app->singleton(BillableRegistry::class);

        $this->app->alias(BillableRegistry::class, 'payable');

        $this->registerPaddleGateway();

        $this->registerRepositories();

        $this->registerServices();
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
     * Make sure Inertia is registered.
     *
     * The portal is an Inertia page, so Payable cannot rely on the host
     * application having discovered Inertia's provider — it may have
     * package discovery turned off, or not use Inertia at all.
     */
    protected function registerInertia(): void
    {
        if (! $this->app->providerIsLoaded(InertiaServiceProvider::class)) {
            $this->app->register(InertiaServiceProvider::class);
        }
    }

    /**
     * Bind the repositories Payable reads its billing records through.
     */
    protected function registerRepositories(): void
    {
        $this->app->singleton(BillableRepository::class, EloquentBillableRepository::class);

        $this->app->singleton(CustomerRepository::class, EloquentCustomerRepository::class);

        $this->app->singleton(SubscriptionRepository::class, EloquentSubscriptionRepository::class);

        $this->app->singleton(TransactionRepository::class, EloquentTransactionRepository::class);
    }

    /**
     * Bind the services that carry out Payable's billing operations.
     *
     * Each is bound to its contract, so an application may swap in its own
     * implementation without touching the controllers.
     */
    protected function registerServices(): void
    {
        $this->app->singleton(BillableResolver::class, BillableResolverImplementation::class);

        $this->app->singleton(CheckoutService::class, CheckoutServiceImplementation::class);

        $this->app->singleton(InvoiceService::class, InvoiceServiceImplementation::class);

        $this->app->singleton(SubscriptionService::class, SubscriptionServiceImplementation::class);

        $this->app->singleton(PaymentMethodService::class, PaymentMethodServiceImplementation::class);

        $this->app->singleton(PortalService::class, PortalServiceImplementation::class);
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

        // The compiled bundle above is all a host needs. The source is
        // published separately for applications that would rather build the
        // portal themselves, which requires a frontend stack Payable does
        // not otherwise assume.
        $this->publishes([
            __DIR__.'/../resources/js' => resource_path('js/vendor/payable'),
            __DIR__.'/../resources/css' => resource_path('css/vendor/payable'),
        ], 'payable-source');

        $this->publishes([
            __DIR__.'/../stubs' => base_path('stubs/payable'),
        ], 'payable-stubs');
    }
}
