<?php

namespace BillKit\Console;

use BillKit\BillKit;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Throwable;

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

        if (! is_file(public_path('vendor/billkit/billkit.js'))) {
            $this->newLine();
            $this->warn('The portal assets are not in place yet.');
            $this->line('Publish them again once the package ships them, or build them from source:');
            $this->line('    npm install && npm run build');
        }
    }

    /**
     * Copy the BillKit provider stub into the application when it does not
     * already exist, so developers can customize billable configuration.
     *
     * @return void
     */
    protected function registerProvider()
    {
        $target = app_path('Providers/BillKitServiceProvider.php');

        if (File::exists($target)) {
            return;
        }

        File::copy(
            __DIR__.'/../../stubs/BillKitServiceProvider.php',
            $target
        );

        $this->comment('Installing BillKit service provider...');
        $this->line('    - '.$target);
        if (! $this->providerIsRegistered()) {
            $this->line('    - Register [App\\Providers\\BillKitServiceProvider::class] in [bootstrap/providers.php] (Laravel 11+) or your [config/app.php].');
        }
    }

    /**
     * Determine if the BillKit service provider has already been registered.
     *
     * @return bool
     */
    protected function providerIsRegistered()
    {
        try {
            $providers = config('app.providers');

            if (is_array($providers)) {
                return Arr::first(
                    $providers,
                    fn ($provider) => str_contains((string) $provider, 'BillKitServiceProvider')
                ) !== null;
            }
        } catch (Throwable) {
        }

        return false;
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
