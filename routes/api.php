<?php

use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\InvoiceStatusController;
use App\Http\Controllers\PaymentServicesController;
use App\Http\Controllers\WorkServicesController;
use Illuminate\Support\Facades\Route;

// Semua endpoint membutuhkan header "Authorization: Bearer <token>".

Route::middleware('auth:sanctum')->group(function () {
    Route::resource('invoice', InvoicesController::class);
    Route::resource('invoice_status', InvoiceStatusController::class);
    Route::resource('work_services', WorkServicesController::class);
    Route::resource('payment_services', PaymentServicesController::class);
});
