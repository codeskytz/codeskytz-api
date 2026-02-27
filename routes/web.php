<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminProjectController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PaymentController;

use App\Http\Controllers\PaymentLinkController;

Route::get('/', function () {
    return view('welcome');
});

// Public Routes
Route::post('/api/contact', [ContactController::class, 'store']);

// Public Payment Link Routes
Route::prefix('api/pay')->group(function () {
    Route::get('/{token}', [PaymentLinkController::class, 'show']);
    Route::post('/{token}/submit', [PaymentLinkController::class, 'submitPayment']);
    Route::get('/{token}/payments', [PaymentLinkController::class, 'getPayments']);
});

// Admin Routes
Route::middleware('api')->group(function () {
    // Projects
    Route::prefix('api/admin/projects')->group(function () {
        Route::get('/', [AdminProjectController::class, 'index']);
        Route::post('/', [AdminProjectController::class, 'store']);
        Route::get('/{project}', [AdminProjectController::class, 'show']);
        Route::put('/{project}', [AdminProjectController::class, 'update']);
        Route::delete('/{project}', [AdminProjectController::class, 'destroy']);
        Route::post('/{project}/publish', [AdminProjectController::class, 'publish']);
        Route::post('/{project}/unpublish', [AdminProjectController::class, 'unpublish']);
    });

    // Contacts
    Route::prefix('api/admin/contacts')->group(function () {
        Route::get('/', [ContactController::class, 'index']);
        Route::get('/unread', [ContactController::class, 'unread']);
        Route::get('/{contact}', [ContactController::class, 'show']);
        Route::post('/{contact}/mark-replied', [ContactController::class, 'markReplied']);
        Route::delete('/{contact}', [ContactController::class, 'destroy']);
    });

    // Payments
    Route::prefix('api/admin/payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::get('/pending', [PaymentController::class, 'pending']);
        Route::get('/completed', [PaymentController::class, 'completed']);
        Route::post('/create', [PaymentController::class, 'createPayment']);
        Route::get('/{payment}', [PaymentController::class, 'show']);
        Route::post('/{payment}/check-status', [PaymentController::class, 'checkStatus']);
        Route::post('/check-status', [PaymentController::class, 'checkStatusByOrderId']);
        Route::get('/by-phone/{phone}', [PaymentController::class, 'getByPhone']);
        Route::delete('/{payment}', [PaymentController::class, 'destroy']);
    });

    // Payment Links
    Route::prefix('api/admin/payment-links')->group(function () {
        Route::get('/', [PaymentLinkController::class, 'index']);
        Route::post('/', [PaymentLinkController::class, 'create']);
        Route::put('/{id}', [PaymentLinkController::class, 'update']);
        Route::delete('/{id}', [PaymentLinkController::class, 'destroy']);
    });
