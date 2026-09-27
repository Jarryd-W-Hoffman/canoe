<?php

namespace Payable;

use Illuminate\Database\Eloquent\Model;
use Payable\Billables\BillableConfiguration;
use Payable\Billables\BillableRegistry;
use Payable\Contracts\Billable;
use Payable\Enums\CancellationPolicy;
use Payable\Enums\ProrationBehavior;

/**
 * The entry point to Payable's configuration.
 *
 * Reading configuration is the one thing every part of the package needs
 * and none of them should own, so it is reached statically here and
 * resolved through the container.
 */
class Payable
{
    /**
     * The registry of configured billable types.
     */
    public static function registry(): BillableRegistry
    {
        return app(BillableRegistry::class);
    }

    /**
     * Get a billable configuration by type key or model class.
     */
    public static function billable(?string $type = null): ?BillableConfiguration
    {
        return static::registry()->billable($type);
    }

    /**
     * Get the billable configuration that governs the given model.
     */
    public static function configurationFor(Billable|Model|string $model): ?BillableConfiguration
    {
        return static::registry()->billableForModel($model);
    }

    /**
     * Guess the billable type key for the given model.
     */
    public static function guessBillableType(Billable|Model $model): string
    {
        return static::registry()->guessBillableType($model);
    }

    /**
     * The type key of the first configured billable.
     */
    public static function defaultBillableType(): ?string
    {
        return static::registry()->defaultBillableType();
    }

    /**
     * Determine if any billable has plans to sell.
     */
    public static function hasBillingEnabled(): bool
    {
        return static::registry()->hasBillingEnabled();
    }

    /**
     * The URI path the billing portal is served from.
     */
    public static function path(): string
    {
        return static::formatPath(config('payable.path', 'billing'));
    }

    /**
     * Strip a path of leading and trailing slashes and any front controller.
     */
    public static function formatPath(string $path): string
    {
        return trim(str_replace('/index.php', '', $path), '/');
    }

    /**
     * The middleware applied to the billing portal routes.
     *
     * @return array<int, string>
     */
    public static function middleware(): array
    {
        return config('payable.middleware', ['web']);
    }

    /**
     * How a plan change is billed.
     */
    public static function prorates(): ProrationBehavior
    {
        return ProrationBehavior::parse(config('payable.prorates'));
    }

    /**
     * How long Paddle's answers may be cached while rendering the portal.
     */
    public static function cacheSeconds(): int
    {
        return (int) config('payable.cache.ttl', 0);
    }

    /**
     * How the portal lets a customer cancel.
     */
    public static function cancellationPolicy(): CancellationPolicy
    {
        return CancellationPolicy::parse(config('payable.cancellation'));
    }

    /**
     * How long the portal waits on a checkout Paddle has not confirmed.
     */
    public static function pendingCheckoutTtl(): int
    {
        return (int) config('payable.pending_checkout_ttl', 600);
    }

    /**
     * The language Paddle's checkout opens in, or null to let Paddle follow
     * the customer's browser.
     */
    public static function checkoutLocale(): ?string
    {
        return config('payable.checkout_locale', 'en');
    }

    /**
     * The cache store used to remember Paddle's answers.
     */
    public static function cacheStore(): ?string
    {
        return config('payable.cache.store');
    }

    public static function brandColor(): string
    {
        return config('payable.brand.color', '#10b981');
    }

    public static function brandLogo(): ?string
    {
        return config('payable.brand.logo');
    }

    public static function dashboardUrl(): string
    {
        return config('payable.dashboard_url', '/dashboard');
    }

    public static function termsUrl(): ?string
    {
        return config('payable.terms_url');
    }

    public static function privacyUrl(): ?string
    {
        return config('payable.privacy_url');
    }

    /**
     * The absolute URL of the billing portal.
     */
    public static function pathUrl(): string
    {
        return url(static::path());
    }

    /**
     * The name of the billing portal route.
     */
    public static function portalRouteName(): string
    {
        return 'payable.portal';
    }

    /**
     * The route URL of the billing portal.
     */
    public static function portalUrl(): string
    {
        return route(static::portalRouteName());
    }

    /**
     * The version of the portal's compiled assets.
     *
     * Inertia uses this to force a full page load when a deploy has
     * replaced the bundle the open page was built against. It is the hash
     * the build recorded, never the file's modification time, which
     * differs between servers that published the same bundle and would
     * bounce customers into a full reload behind a load balancer.
     */
    public static function assetVersion(): ?string
    {
        $manifest = public_path('vendor/payable/manifest.json');

        if (! is_file($manifest)) {
            return null;
        }

        $contents = (string) file_get_contents($manifest);

        $version = json_decode($contents, true)['version'] ?? null;

        // A manifest published before the build recorded a hash is still
        // the same file on every server, so its contents stand in for one.
        return is_string($version) && $version !== '' ? $version : md5($contents);
    }

    /**
     * The URL of one of the portal's compiled assets, stamped with the
     * asset version.
     *
     * The files keep their names from one release to the next, so without
     * the stamp a browser or CDN holding the old bundle would go on serving
     * it — even to the full reload Inertia forces when the version changes.
     */
    public static function asset(string $path): string
    {
        $url = asset('vendor/payable/'.ltrim($path, '/'));

        $version = static::assetVersion();

        return $version === null ? $url : $url.'?id='.urlencode($version);
    }

    /**
     * The parameters Paddle.js is initialized with.
     *
     * @return array<string, mixed>
     */
    public static function paddleConfiguration(): array
    {
        return [
            'environment' => config('cashier.sandbox') ? 'sandbox' : 'production',
            'token' => config('cashier.client_side_token'),
        ];
    }
}
