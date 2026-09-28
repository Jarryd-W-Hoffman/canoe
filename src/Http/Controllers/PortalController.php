<?php

namespace BillKit\Http\Controllers;

use BillKit\Contracts\Services\BillableResolver;
use BillKit\Contracts\Services\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Response;

class PortalController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected PortalService $portal,
    ) {}

    /**
     * Render the billing portal for the resolved billable.
     */
    public function show(Request $request, ?string $type = null, int|string|null $id = null): Response
    {
        $billable = $this->billables->resolve($request, $type, $id);

        return inertia('Portal', $this->portal->stateFor($billable, $request));
    }

    /**
     * Report whether the billable's checkout has been confirmed yet.
     *
     * The portal polls this while it waits on a Paddle webhook.
     */
    public function status(Request $request): JsonResponse
    {
        return response()->json(
            $this->portal->statusFor($this->billables->resolve($request))
        );
    }
}
