<?php

/**
 * BillKit ships its portal compiled.
 *
 * A host installs the package and serves the portal without needing Node,
 * a build step, or a frontend stack of its own, so the bundle is part of
 * what the package distributes. These tests fail a release that would go
 * out without it.
 */
function shippedAsset(string $path): string
{
    return __DIR__.'/../../public/vendor/billkit/'.$path;
}

it('ships the compiled portal bundle', function () {
    expect(shippedAsset('billkit.js'))->toBeFile();

    expect(filesize(shippedAsset('billkit.js')))
        ->toBeGreaterThan(50_000, 'The portal bundle looks truncated.');
});

it('ships the compiled portal stylesheet', function () {
    expect(shippedAsset('billkit.css'))->toBeFile();

    expect(filesize(shippedAsset('billkit.css')))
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
        file_get_contents(shippedAsset('billkit.js')).file_get_contents(shippedAsset('billkit.css'))
    ), 0, 16);

    expect(json_decode(file_get_contents(shippedAsset('manifest.json')), true)['version'])
        ->toBe($hash);
});

it('bundles the portal page rather than expecting the host to build it', function () {
    $bundle = file_get_contents(shippedAsset('billkit.js'));

    expect($bundle)->toContain('BillKit has no page named');
});

it('publishes the compiled assets and the source they are built from', function () {
    $provider = new BillKit\BillKitServiceProvider(app());

    $provider->boot();

    $groups = Illuminate\Support\ServiceProvider::$publishGroups;

    expect($groups)->toHaveKeys(['billkit-assets', 'billkit-source', 'billkit-views']);

    expect(collect($groups['billkit-assets'])->keys()->first())
        ->toContain('public/vendor/billkit');

    expect(collect($groups['billkit-source'])->keys()->first())
        ->toContain('resources/js');
});
