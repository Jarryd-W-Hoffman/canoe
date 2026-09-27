<?php

use Illuminate\Support\Facades\File;

/**
 * Captures a real portal render for the frontend smoke test.
 *
 * The seam between what the server renders and what the bundle expects of
 * it has broken three times: an Inertia client that read the page object
 * from somewhere the server never wrote it, a Paddle callback declared
 * with the wrong arity, and an environment that was never set. Every one
 * left the PHP suite green and the page blank or inert.
 *
 * Neither suite can see that boundary on its own, so this one writes the
 * markup the server actually produced and the frontend suite loads it.
 */
it('captures the rendered portal for the frontend smoke test', function () {
    $user = $this->createBillableUser();

    $this->createSubscription($user, 'pri_pro_monthly');

    $html = $this->actingAs($user)->get('/billing')->assertOk()->getContent();

    $path = __DIR__.'/../js/__fixtures__/portal.html';

    // The fixture is generated, so the directory is not in the repository
    // and a fresh checkout has nowhere to write it.
    File::ensureDirectoryExists(dirname($path));

    file_put_contents($path, $html);

    expect($path)->toBeFile()
        ->and($html)->toContain('data-page')
        ->and($html)->toContain('Paddle.Initialize(');
});
