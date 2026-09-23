<?php

namespace Payable\Contracts\Actions;

use Payable\Contracts\Billable;
use Payable\Plans\PlanOffering;

interface GeneratesCheckoutSessions
{
    /**
     * Create a Paddle.js checkout configuration for the given offering.
     *
     * @return array<string, mixed>
     */
    public function create(Billable $billable, PlanOffering $offering, int $seats = 1): array;
}
