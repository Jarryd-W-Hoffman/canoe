<?php

namespace Payable\Contracts\Services;

use Illuminate\Http\Request;
use Payable\Contracts\Billable;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Resolves the billable a request is acting on and authorizes access to it.
 */
interface BillableResolver
{
    /**
     * Resolve the billable the given request acts on.
     *
     * @throws HttpException
     */
    public function resolve(Request $request, ?string $type = null, int|string|null $id = null): Billable;
}
