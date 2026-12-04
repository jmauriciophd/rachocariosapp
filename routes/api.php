<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\TicketController;
use App\Http\Middleware\RequireOfflineToken;
use Illuminate\Support\Facades\Route;

Route::post('/login-token', [AuthController::class, 'login'])
    ->middleware('throttle:30,1,offline-login')->name('api.login-token');

Route::middleware(['auth:sanctum', RequireOfflineToken::class, 'throttle:120,1,offline-api'])->group(function () {
    Route::post('/logout-token', [AuthController::class, 'logout'])->name('api.logout-token');
    Route::get('/offline/session', [AuthController::class, 'session'])->name('api.offline.session');
    Route::post('/offline/chamados/{ticket}/andamento', [TicketController::class, 'update'])->name('api.offline.update');
    Route::post('/offline/chamados', [TicketController::class, 'store'])->name('api.offline.store');
});
