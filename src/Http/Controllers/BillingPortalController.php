<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Payable\Billables\BillableResolver;
use Payable\Portal\PortalViewModel;

class BillingPortalController extends Controller
{
    /**
     * Render the billing portal for the resolved billable.
     */
    public function show(
        Request $request,
        BillableResolver $billables,
        PortalViewModel $portal,
        ?string $type = null,
        int|string|null $id = null,
    ): View {
        $billable = $billables->resolve($request, $type, $id);

        return view('payable::portal', [
            'portal' => $portal->for($billable, $request),
        ]);
    }
}
