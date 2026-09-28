<?php

namespace BillKit\Exceptions;

use RuntimeException;

/**
 * BillKit's migrations were run before the Cashier tables they extend.
 *
 * Cashier Paddle publishes its migrations but never runs them itself, so
 * this is easy to reach on a fresh install. Failing is the only safe
 * answer: a migration that skipped itself would be recorded as run, and
 * the columns it owed would never be added.
 */
class CashierNotMigrated extends RuntimeException
{
    public static function missingTable(string $table): self
    {
        return new self(
            "BillKit adds columns to Cashier's [{$table}] table, which does not exist yet. "
            .'Publish Cashier\'s migrations with `php artisan vendor:publish --tag="cashier-migrations"`, '
            .'then run `php artisan migrate` again.'
        );
    }
}
