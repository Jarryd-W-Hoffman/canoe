<?php

use BillKit\Console\InstallCommand;
use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * The installer copies BillKit's provider into the application and
 * registers it. Running the whole command would also publish into
 * Testbench's application skeleton, so these drive that one step against
 * an application of their own.
 */
beforeEach(function () {
    $this->base = sys_get_temp_dir().'/billkit-install-'.uniqid();

    File::ensureDirectoryExists($this->base.'/app');
    File::ensureDirectoryExists($this->base.'/bootstrap');

    app()->useAppPath($this->base.'/app');
    app()->useBootstrapPath($this->base.'/bootstrap');

    $this->providers = $this->base.'/bootstrap/providers.php';

    File::put($this->providers, "<?php\n\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n];\n");

    $this->output = new BufferedOutput;
});

afterEach(fn () => File::deleteDirectory($this->base));

function useNamespace(string $namespace): void
{
    (fn () => $this->namespace = $namespace)->call(app());
}

function installProvider($test): void
{
    $command = app(InstallCommand::class);

    $command->setLaravel(app());
    $command->setOutput(new OutputStyle(new ArrayInput([]), $test->output));

    (fn () => $this->registerProvider())->call($command);
}

it('copies the provider into the application and registers it', function () {
    useNamespace('App\\');

    installProvider($this);

    expect(File::get($this->base.'/app/Providers/BillKitServiceProvider.php'))
        ->toContain('namespace App\\Providers;')
        ->and(require $this->providers)->toBe([
            'App\\Providers\\AppServiceProvider',
            'App\\Providers\\BillKitServiceProvider',
        ]);
});

it('writes the provider in the application\'s own namespace', function () {
    useNamespace('Acme\\');

    installProvider($this);

    expect(File::get($this->base.'/app/Providers/BillKitServiceProvider.php'))
        ->toContain('namespace Acme\\Providers;')
        ->toContain('use Acme\\Models\\User;')
        ->not->toContain('App\\')
        ->and(require $this->providers)->toContain('Acme\\Providers\\BillKitServiceProvider');
});

it('leaves an installed provider alone and registers it only once', function () {
    useNamespace('App\\');

    File::ensureDirectoryExists($this->base.'/app/Providers');
    File::put($this->base.'/app/Providers/BillKitServiceProvider.php', '<?php // customized');

    installProvider($this);
    installProvider($this);

    expect(File::get($this->base.'/app/Providers/BillKitServiceProvider.php'))->toBe('<?php // customized')
        ->and(array_count_values(require $this->providers)['App\\Providers\\BillKitServiceProvider'])->toBe(1);
});

it('says how to register the provider when it cannot', function () {
    useNamespace('App\\');

    File::delete($this->providers);

    installProvider($this);

    expect($this->output->fetch())->toContain('Register [App\\Providers\\BillKitServiceProvider::class]');
});

function warnAboutQueue($test): string
{
    $command = app(InstallCommand::class);

    $command->setLaravel(app());
    $command->setOutput(new OutputStyle(new ArrayInput([]), $test->output));

    (fn () => $this->warnIfSettlingInline())->call($command);

    return $test->output->fetch();
}

it('warns that settling is not retried on the sync queue', function () {
    config(['queue.default' => 'sync']);

    expect(warnAboutQueue($this))->toContain('Your queue runs on the [sync] driver.');
});

it('says nothing about the queue when there is a real one', function () {
    config(['queue.default' => 'database', 'queue.connections.database.driver' => 'database']);

    expect(warnAboutQueue($this))->toBe('');
});
