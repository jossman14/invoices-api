<?php

use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\InvoiceStatusController;
use App\Http\Controllers\PaymentServicesController;
use App\Http\Controllers\WorkServicesController;
use Illuminate\Support\Facades\Route;

// Semua endpoint membutuhkan header "Authorization: Bearer <token>".

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('invoice', InvoicesController::class)->whereNumber('invoice');
    Route::apiResource('invoice_status', InvoiceStatusController::class)->whereNumber('invoice_status');

    // "show" pada dua resource ini dicari lewat nomor invoice, sisanya lewat id baris.
    Route::apiResource('work_services', WorkServicesController::class)->except('show')->whereNumber('work_service');
    Route::get('work_services/{invoice_number}', [WorkServicesController::class, 'show'])->name('work_services.show');
    Route::apiResource('payment_services', PaymentServicesController::class)->except('show')->whereNumber('payment_service');
    Route::get('payment_services/{invoice_number}', [PaymentServicesController::class, 'show'])->name('payment_services.show');
});
