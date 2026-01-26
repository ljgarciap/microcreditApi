<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

use App\Http\Controllers\UserController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PaymentController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::apiResource('loans', LoanController::class)->except(['destroy']); // Assuming we don't destroy loans easily
    });

    // Shared or specific routes
    Route::apiResource('clients', ClientController::class);
    
    // Payments (Collector primarily, but Admin can view)
    Route::get('/payments', [PaymentController::class, 'index']); // Everyone can see payments? Or restrict? Let's allow authenticated.
    Route::post('/payments', [PaymentController::class, 'store']); // Collector records payment
});
