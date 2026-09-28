<?php

/**
 * The dependency direction is one way: controller -> service -> repository.
 *
 * These tests pin it, because skipping a layer is easy to do by accident
 * when a controller's job looks like a single lookup.
 */
function sourceFiles(string $directory): array
{
    return glob(__DIR__."/../../src/{$directory}/*.php") ?: [];
}

/**
 * The fully qualified types a class asks for in its constructor.
 */
function constructorDependencies(string $file): array
{
    $source = file_get_contents($file);

    preg_match_all('/^use\s+([\\\\\w]+);/m', $source, $imports);

    $fqn = collect($imports[1])->keyBy(fn (string $import) => class_basename($import));

    preg_match('/function __construct\((.*?)\)\s*\{/s', $source, $signature);

    preg_match_all('/protected\s+\??([\\\\\w]+)\s+\$/', $signature[1] ?? '', $types);

    return array_map(fn (string $type) => $fqn->get($type, $type), $types[1]);
}

it('only lets a controller depend on service contracts', function () {
    foreach (sourceFiles('Http/Controllers') as $file) {
        foreach (constructorDependencies($file) as $dependency) {
            expect($dependency)->toStartWith(
                'BillKit\Contracts\Services\\',
                basename($file).' injects '.$dependency,
            );
        }
    }
});

it('gives each controller exactly one service to call', function () {
    // Working out which billable a request acts on is the request's job
    // (see BillableRequest), so a controller has one service left to call.
    foreach (sourceFiles('Http/Controllers') as $file) {
        expect(constructorDependencies($file))->toHaveCount(1, basename($file).' injects more than one service');
    }
});

it('never lets a controller reach a repository', function () {
    foreach (sourceFiles('Http/Controllers') as $file) {
        expect(file_get_contents($file))->not->toContain('Repositories', basename($file));
    }
});

it('never lets a controller build a query', function () {
    foreach (sourceFiles('Http/Controllers') as $file) {
        expect(file_get_contents($file))
            ->not->toMatch('/::query\(|->newQuery\(|->where\(|DB::/', basename($file));
    }
});

it('keeps query building inside the repositories', function () {
    $offenders = [];

    foreach (['Services', 'Portal', 'Billables', 'Http/Controllers', 'Listeners'] as $layer) {
        foreach (sourceFiles($layer) as $file) {
            if (preg_match('/::query\(|->newQuery\(|DB::table\(/', file_get_contents($file))) {
                $offenders[] = $layer.'/'.basename($file);
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('binds a contract for every service and repository', function () {
    foreach (['Services', 'Repositories'] as $layer) {
        foreach (sourceFiles($layer) as $file) {
            $class = 'BillKit\\'.$layer.'\\'.basename($file, '.php');

            expect(class_implements($class))->not->toBeEmpty($class.' implements no contract');
        }
    }
});

/**
 * The Cashier calls that go to Paddle's API rather than the database.
 */
const PADDLE_CALLS = '/createAsCustomer\(|->swap\(|->cancel\(|->stopCancelation\(|->resume\(|->paymentMethodUpdateTransaction\(|->invoicePdf\(|->previewPrices\(|->nextPayment\(|->asPaddleSubscription\(|Cashier::api\(/';

it('reaches Paddle only through the gateway', function () {
    $offenders = [];

    foreach (['Services', 'Repositories', 'Portal', 'Billables', 'Listeners', 'Http/Controllers', 'Http/Requests'] as $layer) {
        foreach (sourceFiles($layer) as $file) {
            // Calls on the gateway, and on another service's cancel() or
            // resume(), are not calls to Paddle, so only the rest count.
            $source = preg_replace('/\$(this->)?(paddle|subscriptions|subscriptionService)->\w+\(/', '', file_get_contents($file));

            if (preg_match(PADDLE_CALLS, $source)) {
                $offenders[] = $layer.'/'.basename($file);
            }
        }
    }

    expect($offenders)->toBe([]);
});
