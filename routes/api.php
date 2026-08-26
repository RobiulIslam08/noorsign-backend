<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::post('/admin/login', [AdminAuthController::class, 'login']);

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::get('/settings/company/logo', [CompanySettingController::class, 'logo']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/admin/logout', [AdminAuthController::class, 'logout']);
    Route::get('/admin/me', [AdminAuthController::class, 'me']);
    Route::post('/admin/me', [AdminAuthController::class, 'updateMe']);

    Route::get('/settings/company', [CompanySettingController::class, 'show']);
    Route::post('/settings/company', [CompanySettingController::class, 'update'])
        ->middleware('admin.role:super_admin,admin');

    Route::get('/customers', [CustomerController::class, 'index']);
    Route::post('/customers', [CustomerController::class, 'store']);
    Route::post('/customers/due-payments', [InvoicePaymentController::class, 'storeCustomerDue']);
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer');
    Route::post('/customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer');
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::post('/invoices', [InvoiceController::class, 'store']);
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])
        ->where('invoice', '[A-Za-z0-9._-]+');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])
        ->where('invoice', '[A-Za-z0-9._-]+');
    Route::post('/invoice-payments', [InvoicePaymentController::class, 'store']);
    Route::post('/invoices/{invoice}/payments', [InvoicePaymentController::class, 'store'])
        ->where('invoice', '[A-Za-z0-9._-]+');
    Route::get('/payments/{receiptNumber}', [InvoicePaymentController::class, 'show']);

    Route::middleware('admin.role:super_admin,admin')->group(function () {
        Route::get('/admins', [AdminUserController::class, 'index']);
        Route::post('/admins', [AdminUserController::class, 'store']);
        Route::get('/admins/{admin}', [AdminUserController::class, 'show']);
        Route::put('/admins/{admin}', [AdminUserController::class, 'update']);
        Route::post('/admins/{admin}', [AdminUserController::class, 'update']);
        Route::delete('/admins/{admin}', [AdminUserController::class, 'destroy']);
    });
});
