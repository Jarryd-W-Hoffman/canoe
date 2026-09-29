<?php

namespace BillKit;

use BillKit\Billables\BillableRegistry;
use BillKit\Console\CheckPricesCommand;
use BillKit\Console\InstallCommand;
use BillKit\Contracts\Repositories\BillableRepository;
use BillKit\Contracts\Repositories\CustomerRepository;
use BillKit\Contracts\Repositories\SubscriptionRepository;
use BillKit\Contracts\Repositories\TransactionRepository;
use BillKit\Contracts\Services\BillableResolver;
use BillKit\Contracts\Services\CatalogService;
use BillKit\Contracts\Services\CheckoutService;
use BillKit\Contracts\Services\InvoiceService;
use BillKit\Contracts\Services\PaymentMethodService;
use BillKit\Contracts\Services\PortalService;
use BillKit\Contracts\Services\SubscriptionService;
use BillKit\Http\Middleware\VerifyBillableIsPaidUp;
use BillKit\Http\Middleware\VerifyBillableIsSubscribed;
use BillKit\Listeners\SubscriptionCreatedListener;
use BillKit\Listeners\TransactionCompletedListener;
use BillKit\Paddle\CachingPaddleGateway;
use BillKit\Paddle\CashierPaddleGateway;
use BillKit\Paddle\PaddleGateway;
use BillKit\Repositories\EloquentBillableRepository;
use BillKit\Repositories\EloquentCustomerRepository;
use BillKit\Repositories\EloquentSubscriptionRepository;
use BillKit\Repositories\EloquentTransactionRepository;
use BillKit\Services\BillableResolver as BillableResolverImplementation;
use BillKit\Services\CatalogService as CatalogServiceImplementation;
use BillKit\Services\CheckoutService as CheckoutServiceImplementation;
use BillKit\Services\InvoiceService as InvoiceServiceImplementation;
use BillKit\Services\PaymentMethodService as PaymentMethodServiceImplementation;
use BillKit\Services\PortalService as PortalServiceImplementation;
use BillKit\Services\SubscriptionService as SubscriptionServiceImplementation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Paddle\Events\SubscriptionCreated;
use Laravel\Paddle\Events\TransactionCompleted;

class BillKitServiceProvider extends ServiceProvider
{
    /**
     * Register BillKit services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/billkit.php', 'billkit');

        $this->registerInertia();

        $this->app->singleton(BillableRegistry::class);

        $this->app->alias(BillableRegistry::class, 'billkit');

        $this->registerPaddleGateway();

        $this->registerRepositories();

        $this->registerServices();
    }

    /**
     * Bootstrap BillKit services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'billkit');

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'billkit');

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $this->registerCommands();

        $this->registerAbout();

        $this->registerMiddleware();

        $this->registerEvents();

        $this->registerRateLimiters();

        $this->registerPublishing();
    }

    /**
     * Define the rate limits the portal's endpoints are throttled by.
     *
     * "billkit" guards everything that changes billing or asks Paddle for
     * something on the customer's behalf — each such request is a Paddle
     * API call, and a payment method update creates a Paddle transaction
     * every time. "billkit-status" guards the endpoint the portal polls
     * while it waits on a webhook, which it calls up to twenty times a
     * minute. Both are defined once the application has booted, and only
     * if the application has not defined its own, so redefining either
     * name in an application service provider replaces it.
     */
    protected function registerRateLimiters(): void
    {
        $this->app->booted(function () {
            $key = fn (Request $request) => $request->user()?->getAuthIdentifier() ?? $request->ip();

            if (! RateLimiter::limiter('billkit')) {
                RateLimiter::for('billkit', fn (Request $request) => Limit::perMinute(10)->by($key($request)));
            }

            if (! RateLimiter::limiter('billkit-status')) {
                RateLimiter::for('billkit-status', fn (Request $request) => Limit::perMinute(60)->by($key($request)));
            }
        });
    }

    /**
     * Make sure Inertia is registered.
     *
     * The portal is an Inertia page, so BillKit cannot rely on the host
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
     * Bind the repositories BillKit reads its billing records through.
     */
    protected function registerRepositories(): void
    {
        $this->app->singleton(BillableRepository::class, EloquentBillableRepository::class);

        $this->app->singleton(CustomerRepository::class, EloquentCustomerRepository::class);

        $this->app->singleton(SubscriptionRepository::class, EloquentSubscriptionRepository::class);

        $this->app->singleton(TransactionRepository::class, EloquentTransactionRepository::class);
    }

    /**
     * Bind the services that carry out BillKit's billing operations.
     *
     * Each is bound to its contract, so an application may swap in its own
     * implementation without touching the controllers.
     */
    protected function registerServices(): void
    {
        $this->app->singleton(BillableResolver::class, BillableResolverImplementation::class);

        $this->app->singleton(CatalogService::class, CatalogServiceImplementation::class);

        $this->app->singleton(CheckoutService::class, CheckoutServiceImplementation::class);

        $this->app->singleton(InvoiceService::class, InvoiceServiceImplementation::class);

        $this->app->singleton(SubscriptionService::class, SubscriptionServiceImplementation::class);

        $this->app->singleton(PaymentMethodService::class, PaymentMethodServiceImplementation::class);

        $this->app->singleton(PortalService::class, PortalServiceImplementation::class);
    }

    /**
     * Bind the gateway BillKit reaches Paddle through, wrapping it in the
     * caching decorator when the application has asked for one.
     */
    protected function registerPaddleGateway(): void
    {
        $this->app->singleton(PaddleGateway::class, function ($app) {
            $gateway = $app->make(CashierPaddleGateway::class);

            if (($seconds = BillKit::cacheSeconds()) < 1) {
                return $gateway;
            }

            return new CachingPaddleGateway(
                $gateway,
                $app->make(CacheFactory::class)->store(BillKit::cacheStore()),
                $seconds,
            );
        });
    }

    /**
     * Register the BillKit middleware aliases.
     */
    protected function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);

        $router->aliasMiddleware('subscribed', VerifyBillableIsSubscribed::class);

        $router->aliasMiddleware('subscribed.strict', VerifyBillableIsPaidUp::class);
    }

    /**
     * Register the BillKit event listeners.
     */
    protected function registerEvents(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $events->listen(SubscriptionCreated::class, SubscriptionCreatedListener::class);

        $events->listen(TransactionCompleted::class, TransactionCompletedListener::class);
    }

    /**
     * Describe BillKit's setup in `php artisan about`.
     */
    protected function registerAbout(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        AboutCommand::add('BillKit', fn () => [
            'Portal' => '/'.BillKit::path(),
            'Billables' => BillKit::registry()->billables()->keys()->implode(', '),
            'Paddle cache' => BillKit::cacheSeconds() > 0 ? BillKit::cacheSeconds().'s' : 'off',
            'New subscriptions settle' => BillKit::settlesInline()
                ? '<fg=yellow;options=bold>inline, not retried (sync queue)</>'
                : 'on the queue, retried',
        ]);
    }

    /**
     * Register the BillKit install command.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, CheckPricesCommand::class]);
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
            __DIR__.'/../config/billkit.php' => config_path('billkit.php'),
        ], 'billkit-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'billkit-migrations');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/billkit'),
        ], 'billkit-views');

        $this->publishes([
            __DIR__.'/../public/vendor/billkit' => public_path('vendor/billkit'),
        ], 'billkit-assets');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/billkit'),
        ], 'billkit-lang');

        // The compiled bundle above is all a host needs. The source is
        // published separately for applications that would rather build the
        // portal themselves, which requires a frontend stack BillKit does
        // not otherwise assume.
        $this->publishes([
            __DIR__.'/../resources/js' => resource_path('js/vendor/billkit'),
            __DIR__.'/../resources/css' => resource_path('css/vendor/billkit'),
        ], 'billkit-source');

        $this->publishes([
            __DIR__.'/../stubs' => base_path('stubs/billkit'),
        ], 'billkit-stubs');
    }
}
