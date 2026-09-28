<?php

namespace BillKit\Console;

use BillKit\Contracts\Services\CatalogService;
use BillKit\Plans\CatalogFinding;
use Illuminate\Console\Command;

/**
 * Checks every configured price against how it is set up in Paddle.
 *
 * It only reads from Paddle, so it is safe to run anywhere: before a
 * release, in a deploy script, or in CI against the sandbox. It fails on
 * an error, and with --strict on a warning too.
 */
class CheckPricesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'billkit:check-prices {--strict : Fail on warnings as well as errors}';

    /**
     * @var string
     */
    protected $description = 'Check the configured Paddle prices are set up as BillKit expects.';

    public function handle(CatalogService $catalog): int
    {
        if (! config('cashier.api_key')) {
            $this->error('Set PADDLE_API_KEY to check your prices against Paddle.');

            return self::FAILURE;
        }

        ['prices' => $prices, 'findings' => $findings] = $catalog->audit();

        foreach ($findings as $finding) {
            $this->line(sprintf(
                '  <%s>%s</> %s › %s › %s (%s) %s',
                $finding->isError() ? 'fg=red;options=bold' : 'fg=yellow;options=bold',
                $finding->isError() ? 'ERROR' : 'WARN ',
                $finding->billable,
                $finding->plan,
                $finding->price,
                $finding->priceId,
                $finding->message,
            ));
        }

        $errors = count(array_filter($findings, fn (CatalogFinding $finding) => $finding->isError()));
        $warnings = count($findings) - $errors;

        if ($findings !== []) {
            $this->newLine();
        }

        $summary = sprintf('Checked %d %s: %d %s, %d %s.',
            $prices, $prices === 1 ? 'price' : 'prices',
            $errors, $errors === 1 ? 'error' : 'errors',
            $warnings, $warnings === 1 ? 'warning' : 'warnings',
        );

        $failed = $errors > 0 || ($this->option('strict') && $warnings > 0);

        $failed ? $this->error($summary) : $this->info($summary);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
