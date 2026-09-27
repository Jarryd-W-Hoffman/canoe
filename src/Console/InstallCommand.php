<?php

namespace Payable\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Payable\Payable;
use Throwable;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payable:install {--views : Publish the Payable root template}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Payable and publish its configuration and assets.';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $this->comment('Publishing Payable configuration...');
        $this->callSilently('vendor:publish', ['--tag' => 'payable-config']);

        $this->comment('Publishing Payable migrations...');
        $this->callSilently('vendor:publish', ['--tag' => 'payable-migrations']);

        $this->comment('Publishing Payable assets...');
        $this->callSilently('vendor:publish', ['--tag' => 'payable-assets']);

        if ($this->option('views')) {
            $this->comment('Publishing the Payable root template...');
            $this->callSilently('vendor:publish', ['--tag' => 'payable-views']);
        }

        $this->registerProvider();

        $this->registerMigrationHint();

        $this->info('Payable installed successfully.');
        $this->newLine();

        $this->line('Next steps:');
        $this->line('  1. Verify the [cashier-migrations] have been published and run [php artisan migrate].');
        $this->line('  2. Add Cashier::routes() to register the Paddle webhook endpoint.');
        $this->line('  3. Configure your Paddle credentials in your .env file.');
        $this->line('  4. Add the Payable\\HasBilling trait to your billable model(s) and declare them as implementing Payable\\Contracts\\Billable.');
        $this->line('  5. Configure your plans in [config/payable.php] and visit ['.url(Payable::path()).'].');

        if (! is_file(public_path('vendor/payable/payable.js'))) {
            $this->newLine();
            $this->warn('The portal assets are not in place yet.');
            $this->line('Publish them again once the package ships them, or build them from source:');
            $this->line('    npm install && npm run build');
        }
    }

    /**
     * Copy the Payable provider stub into the application when it does not
     * already exist, so developers can customize billable configuration.
     *
     * @return void
     */
    protected function registerProvider()
    {
        $target = app_path('Providers/PayableServiceProvider.php');

        if (File::exists($target)) {
            return;
        }

        File::copy(
            __DIR__.'/../../stubs/PayableServiceProvider.php',
            $target
        );

        $this->comment('Installing Payable service provider...');
        $this->line('    - '.$target);
        if (! $this->providerIsRegistered()) {
            $this->line('    - Register [App\\Providers\\PayableServiceProvider::class] in [bootstrap/providers.php] (Laravel 11+) or your [config/app.php].');
        }
    }

    /**
     * Determine if the Payable service provider has already been registered.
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
                    fn ($provider) => str_contains((string) $provider, 'PayableServiceProvider')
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
