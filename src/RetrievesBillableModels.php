<?php

namespace Payable;

use Illuminate\Http\Request;

trait RetrievesBillableModels
{
    /**
     * Resolve the billable model from the given request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string|null  $type
     * @param  int|string|null  $id
     * @return \Illuminate\Database\Eloquent\Model
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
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