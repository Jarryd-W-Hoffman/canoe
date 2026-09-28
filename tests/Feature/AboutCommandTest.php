<?php

use Illuminate\Support\Facades\Artisan;

/**
 * `php artisan about` is where an application checks how its packages are
 * set up, so BillKit reports the settings that change how it behaves.
 */
function aboutBillKit(): string
{
    Artisan::call('about', ['--only' => 'billkit']);

    return Artisan::output();
}

it('describes how BillKit is set up', function () {
    config(['queue.default' => 'database', 'queue.connections.database.driver' => 'database']);

    expect(aboutBillKit())
        ->toContain('BillKit')
        ->toContain('/billing')
        ->toContain('user')
        ->toContain('on the queue, retried');
});

it('flags that settling a new subscription is not retried on the sync queue', function () {
    config(['queue.default' => 'sync']);

    expect(aboutBillKit())->toContain('inline, not retried (sync queue)');
});
