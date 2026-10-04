<?php

namespace Canoe\Http\Middleware;

use Canoe\Canoe;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Serves the billing portal as a self-contained Inertia application.
 *
 * Canoe ships its own root template, its own compiled bundle and its
 * own asset version, and this middleware is applied only to Canoe's
 * routes. An application that already runs Inertia keeps its own root
 * view and shared props everywhere else; an application that has never
 * heard of Inertia needs no setup of its own.
 */
class HandleCanoeInertiaRequests extends Middleware
{
    /**
     * The root template the portal is rendered into.
     */
    protected $rootView = 'canoe::app';

    /**
     * The asset version, so a deployed bundle invalidates stale pages.
     */
    public function version(Request $request): ?string
    {
        return Canoe::assetVersion();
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
                'color' => Canoe::brandColor(),
                'logo' => Canoe::brandLogo(),
                'logoDark' => Canoe::brandLogoDark(),
                'display' => Canoe::brandDisplay(),
            ],
            'paddle' => Canoe::paddleConfiguration(),
            'appName' => config('app.name', 'Billing'),
            'locale' => app()->getLocale(),
            'translations' => fn () => Canoe::portalTranslations(),
            'flash' => [
                'error' => fn () => $request->session()->get('canoe_error'),
            ],
        ];
    }
}
