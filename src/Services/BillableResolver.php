<?php

namespace BillKit\Services;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\BillableRepository;
use BillKit\Contracts\Services\BillableResolver as BillableResolverContract;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Resolves the billable a request is acting on and authorizes access to it.
 *
 * A request either names a billable in its URL or implies one through the
 * billable type's configured resolver. A billable named in the route is
 * honoured even when the caller does not pass it on, so every endpoint
 * scoped to a billable acts on that billable and never the default one. Either way the request must be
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
        $type ??= $request->route('type');

        $id ??= $request->route('id');

        $configuration = BillKit::billable($type);

        abort_if(is_null($configuration), 404);

        // Anything but a plain key in the URL names nothing.
        if ($id !== null && ! is_int($id) && ! is_string($id)) {
            abort(404);
        }

        $billable = $type && $id
            ? $this->billables->find($configuration->model(), $id)
            : $configuration->resolve($request);

        abort_if(is_null($billable), 404);

        abort_unless($configuration->canAccess($request, $billable), 403);

        return $billable;
    }
}
