<?php

namespace BillKit\Console;

use BillKit\BillKit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billkit:install {--views : Publish the BillKit root template}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install BillKit and publish its configuration and assets.';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $this->comment('Publishing BillKit configuration...');
        $this->callSilently('vendor:publish', ['--tag' => 'billkit-config']);

        $this->comment('Publishing BillKit migrations...');
        $this->callSilently('vendor:publish', ['--tag' => 'billkit-migrations']);

        $this->comment('Publishing BillKit assets...');
        $this->callSilently('vendor:publish', ['--tag' => 'billkit-assets']);

        if ($this->option('views')) {
            $this->comment('Publishing the BillKit root template...');
            $this->callSilently('vendor:publish', ['--tag' => 'billkit-views']);
        }

        $this->registerProvider();

        $this->registerMigrationHint();

        $this->info('BillKit installed successfully.');
        $this->newLine();

        $this->line('Next steps:');
        $this->line('  1. Verify the [cashier-migrations] have been published and run [php artisan migrate].');
        $this->line('  2. Add Cashier::routes() to register the Paddle webhook endpoint.');
        $this->line('  3. Configure your Paddle credentials in your .env file.');
        $this->line('  4. Add the BillKit\\HasBilling trait to your billable model(s) and declare them as implementing BillKit\\Contracts\\Billable.');
        $this->line('  5. Configure your plans in [config/billkit.php] and visit ['.url(BillKit::path()).'].');

        $this->warnIfSettlingInline();

        if (! is_file(public_path('vendor/billkit/billkit.js'))) {
            $this->newLine();
            $this->warn('The portal assets are not in place yet.');
            $this->line('Publish them again once the package ships them, or build them from source:');
            $this->line('    npm ci && npm run build');
        }
    }

    /**
     * Copy the BillKit provider stub into the application and register it.
     *
     * The stub is where an application configures what cannot live in the
     * config file, so it is copied once and never overwritten. It is
     * written in the application's own namespace, and registered in
     * bootstrap/providers.php the way make:provider registers one.
     *
     * @return void
     */
    protected function registerProvider()
    {
        $namespace = rtrim($this->laravel->getNamespace(), '\\');

        $target = $this->laravel->path('Providers/BillKitServiceProvider.php');

        if (! File::exists($target)) {
            File::ensureDirectoryExists(dirname($target));

            File::put($target, str_replace(
                ['namespace App\\', 'use App\\'],
                ["namespace {$namespace}\\", "use {$namespace}\\"],
                File::get(__DIR__.'/../../stubs/BillKitServiceProvider.php'),
            ));

            $this->comment('Installing BillKit service provider...');
            $this->line('    - '.$target);
        }

        $provider = $namespace.'\\Providers\\BillKitServiceProvider';

        if (! ServiceProvider::addProviderToBootstrapFile($provider)) {
            $this->warn("Register [{$provider}::class] in your application's service providers.");
        }
    }

    /**
     * Warn when a failure to settle a new subscription would not be retried.
     *
     * @return void
     */
    protected function warnIfSettlingInline()
    {
        if (! BillKit::settlesInline()) {
            return;
        }

        $this->newLine();
        $this->warn('Your queue runs on the [sync] driver.');
        $this->line('When a new subscription arrives, BillKit cancels the one that was billing the customer before.');
        $this->line('On the sync driver a failure to cancel it is reported but never retried, and the customer may be billed twice.');
        $this->line('Configure a queue connection and run a worker so a failure is tried again.');
    }

    /**
     * Warn the user to run / update Cashier migrations.
     *
     * @return void
     */
    protected function registerMigrationHint()
    {
        if (! File::exists(database_path('migrations/2019_05_03_000001_create_customers_table.php'))) {
            $this->newLine();
            $this->warn('Paddle billing tables have not been published yet.');
            $this->line('Run the following command and then migrate your database:');
            $this->line('    php artisan vendor:publish --tag="cashier-migrations"');
            $this->line('    php artisan migrate');
        }
    }
}
