<?php

use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\IdempotencyMiddleware;
use Illuminate\Support\Facades\Route;

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::get('/orders', [OrderController::class, 'index']);

Route::post('/payments', [PaymentController::class, 'authorize'])
    ->middleware([IdempotencyMiddleware::class, 'throttle:60,1']);
Route::post('/payments/{id}/capture', [PaymentController::class, 'capture'])
    ->middleware('throttle:60,1');
Route::post('/payments/{id}/void', [PaymentController::class, 'void'])
    ->middleware('throttle:60,1');

Route::post('/refunds', [RefundController::class, 'store']);

Route::get('/reports/daily-settlement', [ReportController::class, 'dailySettlement']);


