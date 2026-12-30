<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConcernController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\LoanRequestController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RemittanceController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy']);

    Route::middleware(['mobile', 'access:home'])->group(function () {
        Route::get('/home', HomeController::class);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::put('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereNumber('notification');
        Route::get('/transactions', [TransactionController::class, 'index'])->middleware('access:transactions');
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1');
    });

    Route::middleware('mobile:collector')->group(function () {
        Route::get('/collector/loans', [LoanController::class, 'assigned'])->middleware('access:loans');
        Route::post('/collector/payments', [TransactionController::class, 'store'])->middleware('access:transactions');
        Route::get('/collector/remittances', [RemittanceController::class, 'index'])->middleware('access:transactions');
        Route::post('/remittances', [RemittanceController::class, 'store'])->middleware('access:transactions');
        Route::post('/concerns', [ConcernController::class, 'store'])->middleware('access:concerns');
    });

    Route::middleware(['mobile:borrower', 'access:loans'])->group(function () {
        Route::get('/borrower/loans', [LoanController::class, 'own']);
        Route::post('/loan-requests', [LoanRequestController::class, 'store']);
    });
});
