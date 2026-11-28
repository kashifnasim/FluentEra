<?php

namespace App\Providers;

use App\Learning\FixtureProvider;
use App\Learning\LearningProvider;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LearningProvider::class, FixtureProvider::class);
    }

    public function boot(): void
    {
        if (config('learning.provider') !== 'fixture') {
            throw new \LogicException('Only the local fixture provider is installed.');
        }
    }
}
