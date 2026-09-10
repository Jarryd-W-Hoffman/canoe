<?php

namespace Payable\Contracts\Actions;

use Payable\Plan;

interface GeneratesCheckoutSessions
{
    /**
     * Create a checkout session for the given billable and plan.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $billable
     * @param  \Payable\Plan  $plan
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function create($billable, Plan $plan, $request);
}