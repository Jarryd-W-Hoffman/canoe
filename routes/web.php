<?php

use Illuminate\Support\Facades\Route;
use Payable\Http\Controllers\BillingPortalController;
use Payable\Http\Controllers\CancelSubscriptionController;
use Payable\Http\Controllers\DownloadInvoiceController;
use Payable\Http\Controllers\NewPendingCheckoutController;
use Payable\Http\Controllers\NewSubscriptionController;
use Payable\Http\Controllers\PortalStatusController;
use Payable\Http\Controllers\ResumeSubscriptionController;
use Payable\Http\Controllers\UpdatePaymentMethodController;
use Payable\Http\Controllers\UpdateSubscriptionController;
use Payable\Payable;

Route::middleware(Payable::middleware())->group(function () {

    Route::prefix(Payable::path())->name('payable.')->group(function () {

        Route::get('/status', [PortalStatusController::class, 'show'])
            ->name('status');

        Route::prefix('subscription')->name('subscription.')->group(function () {

            Route::post('/', [NewSubscriptionController::class, 'store'])
                ->name('store');

            Route::put('/', [UpdateSubscriptionController::class, 'update'])
                ->name('update');

            Route::put('/cancel', [CancelSubscriptionController::class, 'update'])
                ->name('cancel');

            Route::put('/resume', [ResumeSubscriptionController::class, 'update'])
                ->name('resume');

            Route::put('/payment-method', [UpdatePaymentMethodController::class, 'update'])
                ->name('payment-method.update');

        });

        Route::post('/pending-checkout', [NewPendingCheckoutController::class, 'store'])->name('pending-checkout.store');
        Route::get('/{type}/{id}/invoices/{transaction}/download', [DownloadInvoiceController::class, 'show'])->name('invoices.download');
        Route::get('/{type?}/{id?}', [BillingPortalController::class, 'show'])->name('portal');
    });

});
