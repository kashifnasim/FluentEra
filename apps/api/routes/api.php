<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Assessments;
use App\Http\Controllers\Attempts;
use App\Http\Controllers\Progress;
use App\Http\Controllers\Recordings;
use App\Learning\Practice;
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

Route::middleware(['auth:sanctum', 'throttle:120,1'])->controller(Assessments::class)->group(function () {
    Route::post('assessments', 'start');
    Route::get('assessments/{id}', 'show')->whereUuid('id');
    Route::post('assessments/{id}/attempts', 'attempt')->whereUuid('id');
    Route::post('assessments/{id}/finish', 'finish')->whereUuid('id');
});

Route::middleware(['auth:sanctum', 'throttle:60,1'])->controller(Recordings::class)->group(function () {
    Route::post('recordings', 'intent');
    Route::post('recordings/{id}/audio', 'upload')->middleware('signed:relative')->name('upload')->whereUuid('id');
    Route::get('recordings/{id}/link', 'link')->whereUuid('id');
    Route::delete('recordings/{id}', 'delete')->whereUuid('id');
});
Route::get('playback/{id}', [Recordings::class, 'playback'])->middleware(['signed:relative', 'throttle:60,1'])->name('playback')->whereUuid('id');

Route::middleware(['auth:sanctum', 'throttle:100,1'])->controller(Attempts::class)->group(function () {
    Route::post('attempts', 'store');
    Route::get('attempts/{id}', 'show')->whereUuid('id');
    Route::post('attempts/{id}/recover', 'recover')->whereUuid('id');
});

Route::get('practice/{task}', fn (string $task) => Practice::present($task))->middleware(['auth:sanctum', 'throttle:100,1']);

Route::middleware(['auth:sanctum', 'throttle:100,1'])->controller(Progress::class)->group(function () {
    Route::get('daily-plans/today', 'today');
    Route::get('reviews', 'queue');
    Route::post('reviews/{id}', 'review')->whereUuid('id');
    Route::get('me/history', 'history');
});
