<?php

/**
 * Canoe ships its portal compiled.
 *
 * A host installs the package and serves the portal without needing Node,
 * a build step, or a frontend stack of its own, so the bundle is part of
 * what the package distributes. These tests fail a release that would go
 * out without it.
 */
function shippedAsset(string $path): string
{
    return __DIR__.'/../../public/vendor/canoe/'.$path;
}

it('ships the compiled portal bundle', function () {
    expect(shippedAsset('canoe.js'))->toBeFile();

    expect(filesize(shippedAsset('canoe.js')))
        ->toBeGreaterThan(50_000, 'The portal bundle looks truncated.');
});

it('ships the compiled portal stylesheet', function () {
    expect(shippedAsset('canoe.css'))->toBeFile();

    expect(filesize(shippedAsset('canoe.css')))
        ->toBeGreaterThan(1_000, 'The portal stylesheet looks truncated.');
});

it('ships a manifest so Inertia can version the assets', function () {
    expect(shippedAsset('manifest.json'))->toBeFile();

    expect(json_decode(file_get_contents(shippedAsset('manifest.json')), true))
        ->toHaveKey('version');
});

it('versions the shipped assets by what they contain', function () {
    // The same hash `npm run build` records, so a bundle rebuilt without
    // its manifest, or a manifest edited by hand, fails here.
    $hash = substr(hash('sha256',
        file_get_contents(shippedAsset('canoe.js')).file_get_contents(shippedAsset('canoe.css'))
    ), 0, 16);

    expect(json_decode(file_get_contents(shippedAsset('manifest.json')), true)['version'])
        ->toBe($hash);
});

it('bundles the portal page rather than expecting the host to build it', function () {
    $bundle = file_get_contents(shippedAsset('canoe.js'));

    expect($bundle)->toContain('Canoe has no page named');
});

it('publishes the compiled assets and the source they are built from', function () {
    $provider = new Canoe\CanoeServiceProvider(app());

    $provider->boot();

    $groups = Illuminate\Support\ServiceProvider::$publishGroups;

    expect($groups)->toHaveKeys(['canoe-assets', 'canoe-source', 'canoe-views']);

    expect(collect($groups['canoe-assets'])->keys()->first())
        ->toContain('public/vendor/canoe');

    expect(collect($groups['canoe-source'])->keys()->first())
        ->toContain('resources/js');
});
