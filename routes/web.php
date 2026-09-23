<?php

use Illuminate\Support\Facades\Route;
use Payable\Http\Controllers\InvoiceController;
use Payable\Http\Controllers\PaymentMethodController;
use Payable\Http\Controllers\PendingCheckoutController;
use Payable\Http\Controllers\PortalController;
use Payable\Http\Controllers\SubscriptionController;
use Payable\Http\Middleware\HandlePayableInertiaRequests;
use Payable\Payable;

Route::middleware(Payable::middleware())->group(function () {

    Route::prefix(Payable::path())->name('payable.')->group(function () {

        Route::get('/status', [PortalController::class, 'status'])
            ->name('status');

        Route::prefix('subscription')->name('subscription.')->group(function () {

            Route::post('/', [SubscriptionController::class, 'store'])
                ->name('store');

            Route::put('/', [SubscriptionController::class, 'update'])
                ->name('update');

            Route::put('/cancel', [SubscriptionController::class, 'cancel'])
                ->name('cancel');

            Route::put('/resume', [SubscriptionController::class, 'resume'])
                ->name('resume');

            Route::put('/payment-method', [PaymentMethodController::class, 'update'])
                ->name('payment-method.update');

        });

        Route::post('/pending-checkout', [PendingCheckoutController::class, 'store'])
            ->name('pending-checkout.store');

        Route::get('/{type}/{id}/invoices/{transaction}/download', [InvoiceController::class, 'download'])
            ->name('invoices.download');

        // Only the portal page itself is an Inertia response; the endpoints
        // above answer with JSON, because the frontend needs their payloads
        // rather than a new page.
        Route::middleware(HandlePayableInertiaRequests::class)
            ->get('/{type?}/{id?}', [PortalController::class, 'show'])
            ->name('portal');

    });

});
