<?php

use Illuminate\Testing\TestResponse;
use Payable\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * The props the portal page was rendered with.
 *
 * The portal is an Inertia page, so its state travels as the page object
 * in the root view rather than as markup.
 *
 * @return array<string, mixed>
 */
function portalPayload(TestResponse $response): array
{
    return $response->viewData('page')['props'] ?? [];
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
