<?php

use BillKit\BillKit;
use Illuminate\Support\Facades\File;

/**
 * Inertia forces a full page load whenever the version the page was built
 * against differs from the server's. Behind a load balancer every server
 * must therefore report the same version for the same bundle, or a
 * customer is bounced into a full reload each time their requests land on
 * a different machine.
 */
beforeEach(function () {
    $this->public = sys_get_temp_dir().'/billkit-public-'.uniqid();

    File::ensureDirectoryExists($this->public.'/vendor/billkit');

    app()->usePublicPath($this->public);
});

afterEach(fn () => File::deleteDirectory($this->public));

function writeManifest(string $contents): string
{
    $path = public_path('vendor/billkit/manifest.json');

    file_put_contents($path, $contents);

    return $path;
}

it('versions the assets by the hash the build recorded', function () {
    writeManifest('{"version":"abc123"}');

    expect(BillKit::assetVersion())->toBe('abc123');
});

it('reports the same version whenever the manifest was written', function () {
    $manifest = writeManifest('{"version":"abc123"}');

    // Two servers that published the same bundle at different times.
    touch($manifest, time() - 3600);

    $first = BillKit::assetVersion();

    touch($manifest, time());

    expect(BillKit::assetVersion())->toBe($first);
});

it('versions a manifest from before the hash by its contents instead', function () {
    $manifest = writeManifest('{"built":"2026-09-27T10:34:44.352Z"}');

    touch($manifest, time() - 3600);

    $first = BillKit::assetVersion();

    touch($manifest, time());

    expect($first)->not->toBeNull()
        ->and(BillKit::assetVersion())->toBe($first);

    writeManifest('{"built":"2026-09-28T09:00:00.000Z"}');

    expect(BillKit::assetVersion())->not->toBe($first);
});

it('falls back to the contents of a manifest it cannot read a version from', function () {
    writeManifest('not json');

    expect(BillKit::assetVersion())->toBe(md5('not json'));

    writeManifest('{"version":42}');

    expect(BillKit::assetVersion())->toBe(md5('{"version":42}'));
});

it('has no version when the assets have not been published', function () {
    expect(BillKit::assetVersion())->toBeNull();
});

it('stamps the asset URLs with the version so caches let go of old bundles', function () {
    writeManifest('{"version":"abc123"}');

    expect(BillKit::asset('billkit.js'))->toBe(asset('vendor/billkit/billkit.js').'?id=abc123')
        ->and(BillKit::asset('billkit.css'))->toBe(asset('vendor/billkit/billkit.css').'?id=abc123');
});

it('leaves the asset URLs unstamped when the assets have not been published', function () {
    expect(BillKit::asset('billkit.js'))->toBe(asset('vendor/billkit/billkit.js'));
});
