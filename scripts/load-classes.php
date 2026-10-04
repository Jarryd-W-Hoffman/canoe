<?php

/*
 * Load every class Canoe ships, to prove the running PHP can compile it.
 *
 * The test suite needs PHP 8.4, because Pest does, but Canoe supports
 * 8.3. CI installs Canoe's runtime dependencies on 8.3 and runs this, so
 * a construct 8.3 cannot parse, or a signature it rejects, fails the build
 * rather than an application on 8.3. PHPStan checks the APIs used against
 * 8.3 as well; together they are as close to running on 8.3 as the tooling
 * allows.
 */

require __DIR__.'/../vendor/autoload.php';

$source = realpath(__DIR__.'/../src');

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source));

$loaded = 0;

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $class = 'Canoe\\'.str_replace(
        ['/', '.php'],
        ['\\', ''],
        substr($file->getPathname(), strlen($source) + 1),
    );

    if (! class_exists($class) && ! interface_exists($class) && ! trait_exists($class) && ! enum_exists($class)) {
        fwrite(STDERR, "Could not load [{$class}] from [{$file->getPathname()}].".PHP_EOL);

        exit(1);
    }

    $loaded++;
}

echo "Loaded {$loaded} classes on PHP ".PHP_VERSION.'.'.PHP_EOL;
