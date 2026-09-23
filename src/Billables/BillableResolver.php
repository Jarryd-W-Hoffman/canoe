<?php

namespace Payable\Billables;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Payable\Payable;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Resolves the billable a request is acting on and authorizes access to it.
 *
 * A request either names a billable in its URL, or implies one through the
 * billable type's configured resolver. Either way the request must be
 * allowed to reach it before any billing detail is exposed.
 */
class BillableResolver
{
    /**
     * Resolve the billable the given request acts on.
     *
     * @throws HttpException
     */
    public function resolve(Request $request, ?string $type = null, int|string|null $id = null): Model
    {
        $configuration = Payable::billable($type);

        abort_if(is_null($configuration), 404);

        $billable = $type && $id
            ? $configuration->model()::findOrFail($id)
            : $configuration->resolve($request);

        abort_if(is_null($billable), 404);

        abort_unless($configuration->canAccess($request, $billable), 403);

        return $billable;
    }
}
