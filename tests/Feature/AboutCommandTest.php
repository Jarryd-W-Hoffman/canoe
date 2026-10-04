<?php

use Illuminate\Support\Facades\Artisan;

/**
 * `php artisan about` is where an application checks how its packages are
 * set up, so Canoe reports the settings that change how it behaves.
 */
function aboutCanoe(): string
{
    Artisan::call('about', ['--only' => 'canoe']);

    return Artisan::output();
}

it('describes how Canoe is set up', function () {
    config(['queue.default' => 'database', 'queue.connections.database.driver' => 'database']);

    expect(aboutCanoe())
        ->toContain('Canoe')
        ->toContain('/billing')
        ->toContain('user')
        ->toContain('on the queue, retried');
});

it('flags that settling a new subscription is not retried on the sync queue', function () {
    config(['queue.default' => 'sync']);

    expect(aboutCanoe())->toContain('inline, not retried (sync queue)');
});
