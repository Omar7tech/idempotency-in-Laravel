<?php

use App\Http\Controllers\DiscountController;
use App\Http\Middleware\IdempotencyMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware([IdempotencyMiddleware::class])->group(function () {
    Route::post('/orders/{order}/discount', action: [DiscountController::class, 'apply'])->name('orders.discount.apply');
});