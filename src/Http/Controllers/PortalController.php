<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Payable\Contracts\Services\BillableResolver;
use Payable\Contracts\Services\PortalService;

class PortalController extends Controller
{
    public function __construct(
        protected BillableResolver $billables,
        protected PortalService $portal,
    ) {}

    /**
     * Render the billing portal for the resolved billable.
     */
    public function show(Request $request, ?string $type = null, int|string|null $id = null): View
    {
        $billable = $this->billables->resolve($request, $type, $id);

        return view('payable::portal', [
            'portal' => $this->portal->stateFor($billable, $request),
        ]);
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
