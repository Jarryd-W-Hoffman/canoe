<?php

namespace Payable\Services;

use Illuminate\Http\Request;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\BillableRepository;
use Payable\Contracts\Services\BillableResolver as BillableResolverContract;
use Payable\Payable;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Resolves the billable a request is acting on and authorizes access to it.
 *
 * A request either names a billable in its URL or implies one through the
 * billable type's configured resolver. Either way the request must be
 * allowed to reach it before any billing detail is exposed.
 */
class BillableResolver implements BillableResolverContract
{
    public function __construct(
        protected BillableRepository $billables,
    ) {}

    /**
     * @throws HttpException
     */
    public function resolve(Request $request, ?string $type = null, int|string|null $id = null): Billable
    {
        $configuration = Payable::billable($type);

        abort_if(is_null($configuration), 404);

        $billable = $type && $id
            ? $this->billables->find($configuration->model(), $id)
            : $configuration->resolve($request);

        abort_if(is_null($billable), 404);

        abort_unless($configuration->canAccess($request, $billable), 403);

        return $billable;
    }
}
