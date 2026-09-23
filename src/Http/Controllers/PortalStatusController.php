<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\Billables\BillableResolver;
use Payable\Contracts\Services\PortalService;

class PortalStatusController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected PortalService $portal,
    ) {}

    /**
     * Report whether the billable's checkout has been confirmed yet.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json(
            $this->portal->statusFor($this->billables->resolve($request))
        );
    }
}
