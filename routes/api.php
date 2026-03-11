<?php
use Illuminate\Support\Facades\Route;

Route::prefix('wallet')->group(function () {
    Route::post('deposit', [\App\Http\Controllers\BalanceController::class, 'deposit']);
    Route::post('withdraw', [\App\Http\Controllers\BalanceController::class, 'withdraw']);
});
