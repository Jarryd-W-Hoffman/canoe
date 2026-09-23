<?php

namespace Payable\Contracts\Actions;

use Illuminate\Database\Eloquent\Model;
use Payable\Plans\PlanOffering;

interface GeneratesCheckoutSessions
{
    /**
     * Create a Paddle.js checkout configuration for the given offering.
     *
     * @return array<string, mixed>
     */
    public function create(Model $billable, PlanOffering $offering, int $seats = 1): array;
}
