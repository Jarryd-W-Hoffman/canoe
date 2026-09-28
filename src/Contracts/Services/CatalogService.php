<?php

namespace BillKit\Contracts\Services;

use BillKit\Plans\CatalogFinding;

/**
 * Checks the plans BillKit is configured to sell against Paddle.
 */
interface CatalogService
{
    /**
     * Check every configured price against how it is set up in Paddle.
     *
     * @return array{prices: int, findings: array<int, CatalogFinding>}
     */
    public function audit(): array;
}
