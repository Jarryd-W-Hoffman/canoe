<?php

namespace BillKit\Http\Middleware;

use BillKit\BillKit;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Serves the billing portal as a self-contained Inertia application.
 *
 * BillKit ships its own root template, its own compiled bundle and its
 * own asset version, and this middleware is applied only to BillKit's
 * routes. An application that already runs Inertia keeps its own root
 * view and shared props everywhere else; an application that has never
 * heard of Inertia needs no setup of its own.
 */
class HandleBillKitInertiaRequests extends Middleware
{
    /**
     * The root template the portal is rendered into.
     */
    protected $rootView = 'billkit::app';

    /**
     * The asset version, so a deployed bundle invalidates stale pages.
     */
    public function version(Request $request): ?string
    {
        return BillKit::assetVersion();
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
                'color' => BillKit::brandColor(),
                'logo' => BillKit::brandLogo(),
                'logoDark' => BillKit::brandLogoDark(),
                'display' => BillKit::brandDisplay(),
            ],
            'paddle' => BillKit::paddleConfiguration(),
            'appName' => config('app.name', 'Billing'),
            'locale' => app()->getLocale(),
            'translations' => fn () => BillKit::portalTranslations(),
            'flash' => [
                'error' => fn () => $request->session()->get('billkit_error'),
            ],
        ];
    }
}
