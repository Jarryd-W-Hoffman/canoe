<?php

namespace Payable\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Payable\FrontendState;
use Payable\RetrievesBillableModels;

class BillingPortalController extends Controller
{
    use RetrievesBillableModels;

    /**
     * Show the billing portal.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string|null  $type
     * @param  int|string|null  $id
     * @return \Illuminate\View\View
     */
    public function show(Request $request, $type = null, $id = null)
    {
        $billable = $this->billable($request, $type, $id);

        return view('payable::portal', [
            'portal' => FrontendState::for($billable, $request),
        ]);
    }
}