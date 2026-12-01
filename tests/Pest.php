<?php

use Canoe\Tests\SandboxTestCase;
use Canoe\Tests\TestCase;
use Illuminate\Testing\TestResponse;

uses(TestCase::class)->in('Feature', 'Unit', 'Manual');

uses(SandboxTestCase::class)->in('Sandbox');

/**
 * The props the portal page was first rendered with.
 *
 * The portal is an Inertia page, so its state travels as the page object
 * in the root view rather than as markup. Anything slow to fetch from
 * Paddle is deferred, so it is missing here.
 *
 * @return array<string, mixed>
 */
function initialPortalPayload(TestResponse $response): array
{
    return $response->viewData('page')['props'] ?? [];
}

/**
 * The props the portal ends up with once its deferred props have loaded.
 *
 * Loads each deferred group with the partial request the client makes
 * after the first render, so a test sees what the customer sees.
 *
 * @return array<string, mixed>
 */
function portalPayload(TestResponse $response): array
{
    $page = $response->viewData('page');

    $props = $page['props'] ?? [];

    foreach ($page['deferredProps'] ?? [] as $group) {
        $props = array_merge($props, deferredPortalProps($page, $group));
    }

    return $props;
}

/**
 * Request the given deferred props the way the client does.
 *
 * @param  array<string, mixed>  $page
 * @param  array<int, string>  $props
 * @return array<string, mixed>
 */
function deferredPortalProps(array $page, array $props): array
{
    // Headers for this request only, so the test's next request is a
    // plain page load again.
    return test()
        ->get($page['url'], [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) ($page['version'] ?? ''),
            'X-Inertia-Partial-Component' => $page['component'],
            'X-Inertia-Partial-Data' => implode(',', $props),
        ])
        ->assertOk()
        ->json('props');
}

/**
 * The Inertia component the response rendered.
 */
function portalComponent(TestResponse $response): ?string
{
    return $response->viewData('page')['component'] ?? null;
}

/**
 * The invoice numbers on a page of the portal's invoice paginator.
 *
 * @param  array<string, mixed>  $invoices
 * @return array<int, string>
 */
function invoiceNumbers(array $invoices): array
{
    return collect($invoices['data'])
        ->reject(fn (array $invoice) => $invoice['upcoming'] ?? false)
        ->pluck('number')
        ->values()
        ->all();
}
