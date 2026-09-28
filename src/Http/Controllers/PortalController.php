<?php

namespace BillKit\Http\Controllers;

use BillKit\Contracts\Services\PortalService;
use BillKit\Http\Requests\BillableRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Inertia\Response;

class PortalController extends Controller
{
    public function __construct(
        protected PortalService $portal,
    ) {}

    /**
     * Render the billing portal for the resolved billable.
     */
    public function show(BillableRequest $request): Response
    {
        return inertia('Portal', $this->portal->stateFor($request->billable(), $request));
    }

    /**
     * Report whether the billable's checkout has been confirmed yet.
     *
     * The portal polls this while it waits on a Paddle webhook.
     */
    public function status(BillableRequest $request): JsonResponse
    {
        return response()->json(
            $this->portal->statusFor($request->billable())
        );
    }
}
