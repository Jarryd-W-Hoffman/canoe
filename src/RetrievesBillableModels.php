<?php

namespace Payable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

trait RetrievesBillableModels
{
    /**
     * Resolve the billable model from the given request.
     *
     * @param  string|null  $type
     * @param  int|string|null  $id
     * @return Model
     *
     * @throws HttpException
     */
    public function billable(Request $request, $type = null, $id = null)
    {
        $configuration = Payable::billable($type ?: Payable::defaultBillableType());

        $billable = $type && $id
            ? $configuration->model()::findOrFail($id)
            : $configuration->resolve($request);

        abort_unless($configuration->canAccess($request, $billable), 403);

        return $billable;
    }
}
