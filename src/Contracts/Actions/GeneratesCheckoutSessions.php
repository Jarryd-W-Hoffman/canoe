<?php

namespace Payable\Contracts\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Payable\Plan;

interface GeneratesCheckoutSessions
{
    /**
     * Create a checkout session for the given billable and plan.
     *
     * @param  Model  $billable
     * @param  Request  $request
     * @return mixed
     */
    public function create($billable, Plan $plan, $request);
}
