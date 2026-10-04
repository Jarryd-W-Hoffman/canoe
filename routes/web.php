<?php

use Canoe\Canoe;
use Canoe\Http\Controllers\InvoiceController;
use Canoe\Http\Controllers\PaymentMethodController;
use Canoe\Http\Controllers\PendingCheckoutController;
use Canoe\Http\Controllers\PortalController;
use Canoe\Http\Controllers\SubscriptionController;
use Canoe\Http\Middleware\HandleCanoeInertiaRequests;
use Illuminate\Support\Facades\Route;

/*
 * The endpoints the portal calls while a customer works in it. They are
 * registered twice: scoped to a billable named in the URL, which is what
 * the portal itself uses so that a team's portal acts on the team, and
 * unscoped, acting on the default billable its resolver returns.
 */
$endpoints = function () {

    Route::get('/status', [PortalController::class, 'status'])
        ->middleware('throttle:canoe-status')
        ->name('status');

    Route::prefix('subscription')->middleware('throttle:canoe')->name('subscription.')->group(function () {

        Route::post('/', [SubscriptionController::class, 'store'])
            ->name('store');

        Route::put('/', [SubscriptionController::class, 'update'])
            ->name('update');

        Route::put('/cancel', [SubscriptionController::class, 'cancel'])
            ->name('cancel');

        Route::put('/pause', [SubscriptionController::class, 'pause'])
            ->name('pause');

        Route::put('/resume', [SubscriptionController::class, 'resume'])
            ->name('resume');

        Route::put('/payment-method', [PaymentMethodController::class, 'update'])
            ->name('payment-method.update');

    });

    Route::post('/pending-checkout', [PendingCheckoutController::class, 'store'])
        ->middleware('throttle:canoe')
        ->name('pending-checkout.store');

};

Route::middleware(Canoe::middleware())->group(function () use ($endpoints) {

    Route::prefix(Canoe::path())->name('canoe.')->group(function () use ($endpoints) {

        Route::group([], $endpoints);

        Route::prefix('{type}/{id}')->name('billable.')->group($endpoints);

        Route::get('/{type}/{id}/invoices/{transaction}/download', [InvoiceController::class, 'download'])
            ->middleware('throttle:canoe')
            ->name('invoices.download');

        // Only the portal page itself is an Inertia response; the endpoints
        // above answer with JSON, because the frontend needs their payloads
        // rather than a new page.
        Route::middleware(HandleCanoeInertiaRequests::class)
            ->get('/{type?}/{id?}', [PortalController::class, 'show'])
            ->name('portal');

    });

});
