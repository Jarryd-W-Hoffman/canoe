<?php

namespace Payable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class Payable
{
    /**
     * Get the Payable manager instance.
     *
     * @return PayableManager
     */
    public static function manager()
    {
        return app('payable');
    }

    /**
     * Get a billable configuration builder by type key or model class.
     *
     * @param  string|null  $type
     * @return BillableConfigurationBuilder|null
     */
    public static function billable($type = null)
    {
        return static::manager()->billable($type);
    }

    /**
     * Get the billable configuration and merge with the model instance.
     *
     * @param  Model  $model
     * @return BillableConfigurationBuilder|null
     */
    public static function configurationFor($model)
    {
        return static::manager()->billableForModel($model);
    }

    /**
     * Guess the billable type key for the given customer model.
     *
     * @param  Model  $model
     * @return string
     */
    public static function guessBillableType($model)
    {
        return static::manager()->guessBillableType($model);
    }

    /**
     * Get the default billable type key.
     *
     * @return string|null
     */
    public static function defaultBillableType()
    {
        return static::manager()->defaultBillableType();
    }

    /**
     * Determine if billing has been enabled for the application.
     *
     * @return bool
     */
    public static function hasBillingEnabled()
    {
        return static::manager()->hasBillingEnabled();
    }

    /**
     * Get the URI path of the billing portal.
     *
     * @return string
     */
    public static function path()
    {
        return static::formatPath(config('payable.path', 'billing'));
    }

    /**
     * Format the given path so that it does not contain leading or trailing slashes.
     *
     * @param  string  $path
     * @return string
     */
    public static function formatPath($path)
    {
        return trim(str_replace('/index.php', '', $path), '/');
    }

    /**
     * Get the middleware applied to the billing portal routes.
     *
     * @return array
     */
    public static function middleware()
    {
        return config('payable.middleware', ['web']);
    }

    /**
     * Get the proration behavior used when changing plans.
     *
     * @return string
     */
    public static function prorates()
    {
        return config('payable.prorates', 'prorated_immediately');
    }

    /**
     * Get the brand color for the billing portal.
     *
     * @return string
     */
    public static function brandColor()
    {
        return config('payable.brand.color', '#10b981');
    }

    /**
     * Get the brand logo path for the billing portal.
     *
     * @return string|null
     */
    public static function brandLogo()
    {
        return config('payable.brand.logo');
    }

    /**
     * Get the dashboard URL.
     *
     * @return string
     */
    public static function dashboardUrl()
    {
        return config('payable.dashboard_url', '/dashboard');
    }

    /**
     * Get the terms URL.
     *
     * @return string|null
     */
    public static function termsUrl()
    {
        return config('payable.terms_url');
    }

    /**
     * Get the privacy policy URL.
     *
     * @return string|null
     */
    public static function privacyUrl()
    {
        return config('payable.privacy_url');
    }

    /**
     * Get the path to the billing portal.
     *
     * @return string
     */
    public static function pathUrl()
    {
        return url(static::path());
    }

    /**
     * Get the portal route name.
     *
     * @return string
     */
    public static function portalRouteName()
    {
        return 'payable.portal';
    }

    /**
     * Get the URL to the billing portal.
     *
     * @return string
     */
    public static function portalUrl()
    {
        return route(static::portalRouteName());
    }

    /**
     * Get the Paddle.js initialization parameters.
     *
     * @return array
     */
    public static function paddleConfiguration()
    {
        return [
            'environment' => config('cashier.sandbox') ? 'sandbox' : 'production',
            'token' => config('cashier.client_side_token'),
        ];
    }

    /**
     * Pass-through calls to the manager.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return mixed
     */
    public static function __callStatic($method, $parameters)
    {
        return static::manager()->{$method}(...$parameters);
    }
}
