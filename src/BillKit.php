<?php

namespace BillKit;

use BillKit\Billables\BillableConfiguration;
use BillKit\Billables\BillableRegistry;
use BillKit\Contracts\Billable;
use BillKit\Enums\CancellationPolicy;
use BillKit\Enums\PausePolicy;
use BillKit\Enums\ProrationBehavior;
use BillKit\Paddle\CheckoutLocale;
use Illuminate\Database\Eloquent\Model;

/**
 * The entry point to BillKit's configuration.
 *
 * Reading configuration is the one thing every part of the package needs
 * and none of them should own, so it is reached statically here and
 * resolved through the container.
 */
class BillKit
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
        return static::formatPath(config('billkit.path', 'billing'));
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
        return config('billkit.middleware', ['web']);
    }

    /**
     * How a plan change is billed.
     */
    public static function prorates(): ProrationBehavior
    {
        return ProrationBehavior::parse(config('billkit.prorates'));
    }

    /**
     * How long Paddle's answers may be cached while rendering the portal.
     */
    public static function cacheSeconds(): int
    {
        return (int) config('billkit.cache.ttl', 0);
    }

    /**
     * How the portal lets a customer cancel.
     */
    public static function cancellationPolicy(): CancellationPolicy
    {
        return CancellationPolicy::parse(config('billkit.cancellation'));
    }

    /**
     * Whether, and how, the portal lets a customer pause.
     */
    public static function pausePolicy(): PausePolicy
    {
        return PausePolicy::parse(config('billkit.pausing'));
    }

    /**
     * Whether a past-due customer keeps access to routes guarded by the
     * "subscribed" middleware while Paddle retries their payment.
     */
    public static function allowsPastDueAccess(): bool
    {
        return (bool) config('billkit.past_due_access', false);
    }

    /**
     * How long the portal waits on a checkout Paddle has not confirmed.
     */
    public static function pendingCheckoutTtl(): int
    {
        return (int) config('billkit.pending_checkout_ttl', 600);
    }

    /**
     * The language Paddle's checkout opens in, or null to let Paddle follow
     * the customer's browser.
     *
     * By default it follows the application's locale, as the portal does.
     * Where Paddle has no checkout in that language it opens in the
     * fallback locale's, which is the language the portal falls back to as
     * well; failing that too, Paddle follows the browser.
     */
    public static function checkoutLocale(): ?string
    {
        $configured = config('billkit.checkout_locale', 'app');

        if ($configured !== 'app') {
            return $configured;
        }

        return CheckoutLocale::for(app()->getLocale())
            ?? CheckoutLocale::for(app()->getFallbackLocale());
    }

    /**
     * Determine if queued work runs inline, on the sync queue driver.
     *
     * Settling a new subscription cancels the one billing the customer
     * before, which is a call to Paddle. On a real queue a failure is
     * retried; inline it is reported and never tried again, because Paddle
     * does not resend the webhook.
     */
    public static function settlesInline(): bool
    {
        $connection = config('queue.default');

        return config("queue.connections.{$connection}.driver", 'sync') === 'sync';
    }

    /**
     * The cache store used to remember Paddle's answers.
     */
    public static function cacheStore(): ?string
    {
        return config('billkit.cache.store');
    }

    /**
     * Everything the portal says, in the application's locale.
     *
     * A translation may leave lines out, so it is laid over the fallback
     * locale's, and over BillKit's English beneath that: a line nobody
     * translated is still said in some language, never shown as its key.
     *
     * @return array<string, mixed>
     */
    public static function portalTranslations(): array
    {
        $translator = app('translator');

        $locales = array_unique(['en', $translator->getFallback(), $translator->getLocale()]);

        return array_replace_recursive(...array_map(function (string $locale) use ($translator) {
            $lines = $translator->get('billkit::portal', [], $locale, false);

            return is_array($lines) ? $lines : [];
        }, $locales));
    }

    public static function brandColor(): string
    {
        return config('billkit.brand.color', '#10b981');
    }

    public static function brandLogo(): ?string
    {
        return config('billkit.brand.logo');
    }

    /**
     * The logo shown in place of the regular one when the customer's system
     * is set to dark mode, for a logo that would be lost on a dark header.
     *
     * It only stands in for a logo, so without one it is not shown either.
     */
    public static function brandLogoDark(): ?string
    {
        return static::brandLogo() ? config('billkit.brand.logo_dark') : null;
    }

    /**
     * What the portal header shows: "both", "logo" or "name".
     *
     * Without a logo there is only the name to show, and an unknown value
     * shows both, as the header always has.
     */
    public static function brandDisplay(): string
    {
        if (! static::brandLogo()) {
            return 'name';
        }

        $display = config('billkit.brand.display', 'both');

        return in_array($display, ['both', 'logo', 'name'], true) ? $display : 'both';
    }

    public static function dashboardUrl(): string
    {
        return config('billkit.dashboard_url', '/dashboard');
    }

    public static function termsUrl(): ?string
    {
        return config('billkit.terms_url');
    }

    public static function privacyUrl(): ?string
    {
        return config('billkit.privacy_url');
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
        return 'billkit.portal';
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
        $manifest = public_path('vendor/billkit/manifest.json');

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
        $url = asset('vendor/billkit/'.ltrim($path, '/'));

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
