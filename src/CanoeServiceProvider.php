<?php

namespace Canoe;

use Canoe\Billables\BillableRegistry;
use Canoe\Console\CheckPricesCommand;
use Canoe\Console\InstallCommand;
use Canoe\Contracts\Repositories\BillableRepository;
use Canoe\Contracts\Repositories\CustomerRepository;
use Canoe\Contracts\Repositories\SubscriptionRepository;
use Canoe\Contracts\Repositories\TransactionRepository;
use Canoe\Contracts\Services\BillableResolver;
use Canoe\Contracts\Services\CatalogService;
use Canoe\Contracts\Services\CheckoutService;
use Canoe\Contracts\Services\InvoiceService;
use Canoe\Contracts\Services\PaymentMethodService;
use Canoe\Contracts\Services\PortalService;
use Canoe\Contracts\Services\SubscriptionService;
use Canoe\Http\Middleware\VerifyBillableIsPaidUp;
use Canoe\Http\Middleware\VerifyBillableIsSubscribed;
use Canoe\Listeners\SubscriptionCreatedListener;
use Canoe\Listeners\TransactionCompletedListener;
use Canoe\Paddle\CachingPaddleGateway;
use Canoe\Paddle\CashierPaddleGateway;
use Canoe\Paddle\PaddleGateway;
use Canoe\Repositories\EloquentBillableRepository;
use Canoe\Repositories\EloquentCustomerRepository;
use Canoe\Repositories\EloquentSubscriptionRepository;
use Canoe\Repositories\EloquentTransactionRepository;
use Canoe\Services\BillableResolver as BillableResolverImplementation;
use Canoe\Services\CatalogService as CatalogServiceImplementation;
use Canoe\Services\CheckoutService as CheckoutServiceImplementation;
use Canoe\Services\InvoiceService as InvoiceServiceImplementation;
use Canoe\Services\PaymentMethodService as PaymentMethodServiceImplementation;
use Canoe\Services\PortalService as PortalServiceImplementation;
use Canoe\Services\SubscriptionService as SubscriptionServiceImplementation;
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

class CanoeServiceProvider extends ServiceProvider
{
    /**
     * Register Canoe services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/canoe.php', 'canoe');

        $this->registerInertia();

        $this->app->singleton(BillableRegistry::class);

        $this->app->alias(BillableRegistry::class, 'canoe');

        $this->registerPaddleGateway();

        $this->registerRepositories();

        $this->registerServices();
    }

    /**
     * Bootstrap Canoe services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'canoe');

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'canoe');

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
     * "canoe" guards everything that changes billing or asks Paddle for
     * something on the customer's behalf — each such request is a Paddle
     * API call, and a payment method update creates a Paddle transaction
     * every time. "canoe-status" guards the endpoint the portal polls
     * while it waits on a webhook, which it calls up to twenty times a
     * minute. Both are defined once the application has booted, and only
     * if the application has not defined its own, so redefining either
     * name in an application service provider replaces it.
     */
    protected function registerRateLimiters(): void
    {
        $this->app->booted(function () {
            $key = fn (Request $request) => $request->user()?->getAuthIdentifier() ?? $request->ip();

            if (! RateLimiter::limiter('canoe')) {
                RateLimiter::for('canoe', fn (Request $request) => Limit::perMinute(10)->by($key($request)));
            }

            if (! RateLimiter::limiter('canoe-status')) {
                RateLimiter::for('canoe-status', fn (Request $request) => Limit::perMinute(60)->by($key($request)));
            }
        });
    }

    /**
     * Make sure Inertia is registered.
     *
     * The portal is an Inertia page, so Canoe cannot rely on the host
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
     * Bind the repositories Canoe reads its billing records through.
     */
    protected function registerRepositories(): void
    {
        $this->app->singleton(BillableRepository::class, EloquentBillableRepository::class);

        $this->app->singleton(CustomerRepository::class, EloquentCustomerRepository::class);

        $this->app->singleton(SubscriptionRepository::class, EloquentSubscriptionRepository::class);

        $this->app->singleton(TransactionRepository::class, EloquentTransactionRepository::class);
    }

    /**
     * Bind the services that carry out Canoe's billing operations.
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
     * Bind the gateway Canoe reaches Paddle through, wrapping it in the
     * caching decorator when the application has asked for one.
     */
    protected function registerPaddleGateway(): void
    {
        $this->app->singleton(PaddleGateway::class, function ($app) {
            $gateway = $app->make(CashierPaddleGateway::class);

            if (($seconds = Canoe::cacheSeconds()) < 1) {
                return $gateway;
            }

            return new CachingPaddleGateway(
                $gateway,
                $app->make(CacheFactory::class)->store(Canoe::cacheStore()),
                $seconds,
            );
        });
    }

    /**
     * Register the Canoe middleware aliases.
     */
    protected function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);

        $router->aliasMiddleware('subscribed', VerifyBillableIsSubscribed::class);

        $router->aliasMiddleware('subscribed.strict', VerifyBillableIsPaidUp::class);
    }

    /**
     * Register the Canoe event listeners.
     */
    protected function registerEvents(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $events->listen(SubscriptionCreated::class, SubscriptionCreatedListener::class);

        $events->listen(TransactionCompleted::class, TransactionCompletedListener::class);
    }

    /**
     * Describe Canoe's setup in `php artisan about`.
     */
    protected function registerAbout(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        AboutCommand::add('Canoe', fn () => [
            'Portal' => '/'.Canoe::path(),
            'Billables' => Canoe::registry()->billables()->keys()->implode(', '),
            'Paddle cache' => Canoe::cacheSeconds() > 0 ? Canoe::cacheSeconds().'s' : 'off',
            'New subscriptions settle' => Canoe::settlesInline()
                ? '<fg=yellow;options=bold>inline, not retried (sync queue)</>'
                : 'on the queue, retried',
        ]);
    }

    /**
     * Register the Canoe install command.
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
            __DIR__.'/../config/canoe.php' => config_path('canoe.php'),
        ], 'canoe-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'canoe-migrations');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/canoe'),
        ], 'canoe-views');

        $this->publishes([
            __DIR__.'/../public/vendor/canoe' => public_path('vendor/canoe'),
        ], 'canoe-assets');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/canoe'),
        ], 'canoe-lang');

        // The compiled bundle above is all a host needs. The source is
        // published separately for applications that would rather build the
        // portal themselves, which requires a frontend stack Canoe does
        // not otherwise assume.
        $this->publishes([
            __DIR__.'/../resources/js' => resource_path('js/vendor/canoe'),
            __DIR__.'/../resources/css' => resource_path('css/vendor/canoe'),
        ], 'canoe-source');

        $this->publishes([
            __DIR__.'/../stubs' => base_path('stubs/canoe'),
        ], 'canoe-stubs');
    }
}
