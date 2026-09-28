<?php

namespace BillKit\Repositories;

use BillKit\Contracts\Billable;
use BillKit\Contracts\Repositories\BillableRepository;
use Illuminate\Database\Eloquent\Model;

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
