<?php

use Illuminate\Support\Facades\Schema;

/**
 * Payable's migrations add columns to the customers table Cashier creates.
 *
 * Cashier Paddle only publishes its migrations, it never runs them, so an
 * application can reach Payable's before that table exists. A migration
 * that skipped itself there would still be recorded as run, and the
 * columns it owed would never arrive.
 */
function payableMigration(string $name): object
{
    return require __DIR__.'/../../database/migrations/'.$name.'.php';
}

dataset('migrations', [
    'pending checkout id' => ['2026_09_06_000001_add_pending_checkout_id_to_customers_table'],
    'pending checkout at' => ['2026_09_26_000001_add_pending_checkout_at_to_customers_table'],
]);

it('refuses to run before Cashier has created the customers table', function (string $name) {
    Schema::drop('customers');

    expect(fn () => payableMigration($name)->up())
        ->toThrow(RuntimeException::class, 'php artisan vendor:publish --tag="cashier-migrations"');
})->with('migrations');

it('runs again without failing on a column that is already there', function (string $name) {
    payableMigration($name)->up();

    expect(Schema::hasColumns('customers', ['pending_checkout_id', 'pending_checkout_at']))->toBeTrue();
})->with('migrations');

it('rolls back and forward again', function () {
    payableMigration('2026_09_26_000001_add_pending_checkout_at_to_customers_table')->down();
    payableMigration('2026_09_06_000001_add_pending_checkout_id_to_customers_table')->down();

    expect(Schema::hasColumn('customers', 'pending_checkout_id'))->toBeFalse()
        ->and(Schema::hasColumn('customers', 'pending_checkout_at'))->toBeFalse();

    payableMigration('2026_09_06_000001_add_pending_checkout_id_to_customers_table')->up();
    payableMigration('2026_09_26_000001_add_pending_checkout_at_to_customers_table')->up();

    expect(Schema::hasColumns('customers', ['pending_checkout_id', 'pending_checkout_at']))->toBeTrue();
});

it('rolls back quietly when there is nothing to roll back', function (string $name) {
    Schema::drop('customers');

    payableMigration($name)->down();

    expect(Schema::hasTable('customers'))->toBeFalse();
})->with('migrations');
