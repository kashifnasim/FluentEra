<?php

use Illuminate\Support\Facades\Route;

Route::get('health', fn () => ['service' => 'FluentEra', 'provider' => config('learning.provider')]);
