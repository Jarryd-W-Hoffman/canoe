<?php

namespace Payable\Repositories;

use Illuminate\Database\Eloquent\Model;
use Payable\Contracts\Billable;
use Payable\Contracts\Repositories\BillableRepository;

class EloquentBillableRepository implements BillableRepository
{
    /**
     * @param  class-string  $model
     */
    public function find(string $model, int|string $id): ?Billable
    {
        if (! is_subclass_of($model, Model::class)) {
            return null;
        }

        $billable = $model::query()->find($id);

        return $billable instanceof Billable ? $billable : null;
    }
}
