<?php

use App\Http\Controllers\Account;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => ['service' => 'FluentEra', 'provider' => config('learning.provider')]);

Route::middleware('throttle:6,1')->group(function () {
    Route::post('register', [Account::class, 'register']);
    Route::post('login', [Account::class, 'login']);
});
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('me/profile', [Account::class, 'profile']);
    Route::patch('me/profile', [Account::class, 'update']);
    Route::post('logout', [Account::class, 'logout']);
});
