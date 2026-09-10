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

$middleware = config('payable.middleware', ['web']);

Route::middleware($middleware)->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Billing Portal
    |--------------------------------------------------------------------------
    */

    Route::get(Payable::path().'/{type?}/{id?}', [BillingPortalController::class, 'show'])
        ->name('payable.portal');

    /*
    |--------------------------------------------------------------------------
    | Billing Actions
    |--------------------------------------------------------------------------
    */

    Route::prefix('payable')->group(function () {
        Route::post('/subscription', [NewSubscriptionController::class, 'store']);

        Route::put('/subscription', [UpdateSubscriptionController::class, 'update']);

        Route::put('/subscription/cancel', [CancelSubscriptionController::class, 'update']);

        Route::put('/subscription/resume', [ResumeSubscriptionController::class, 'update']);

        Route::put('/subscription/payment-method', [UpdatePaymentMethodController::class, 'update']);

        Route::post('/pending-checkout', [NewPendingCheckoutController::class, 'store']);

        Route::get('/status', [PortalStatusController::class, 'show']);

        Route::get('/{type}/{id}/invoices/{transaction}/download', [DownloadInvoiceController::class, 'show'])
            ->name('payable.invoices.download');
    });
});