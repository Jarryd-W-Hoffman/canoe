<?php

namespace Payable\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Payable\Payable;

/**
 * Serves the billing portal as a self-contained Inertia application.
 *
 * Payable ships its own root template, its own compiled bundle and its
 * own asset version, and this middleware is applied only to Payable's
 * routes. An application that already runs Inertia keeps its own root
 * view and shared props everywhere else; an application that has never
 * heard of Inertia needs no setup of its own.
 */
class HandlePayableInertiaRequests extends Middleware
{
    /**
     * The root template the portal is rendered into.
     */
    protected $rootView = 'payable::app';

    /**
     * The asset version, so a deployed bundle invalidates stale pages.
     */
    public function version(Request $request): ?string
    {
        return Payable::assetVersion();
    }

    /**
     * The props shared with every page of the portal.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            'brand' => [
                'color' => Payable::brandColor(),
                'logo' => Payable::brandLogo(),
            ],
            'paddle' => Payable::paddleConfiguration(),
            'appName' => config('app.name', 'Billing'),
            'flash' => [
                'error' => fn () => $request->session()->get('payable_error'),
            ],
        ];
    }
}
