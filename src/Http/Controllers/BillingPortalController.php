<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Payable\Billables\BillableResolver;
use Payable\Contracts\Services\PortalService;

class BillingPortalController extends Controller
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
}
