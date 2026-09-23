<?php

namespace Payable\Contracts\Services;

use Illuminate\Http\Request;
use Payable\Contracts\Billable;

/**
 * Assembles everything the billing portal needs to render itself.
 */
interface PortalService
{
    /**
     * The state the portal page is handed as JSON.
     *
     * @return array<string, mixed>
     */
    public function stateFor(Billable $billable, Request $request): array;

    /**
     * The short status the portal polls while a checkout is confirmed.
     *
     * @return array<string, mixed>
     */
    public function statusFor(Billable $billable): array;
}
