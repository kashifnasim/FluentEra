<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (config('learning.provider') !== 'fixture') {
            throw new \LogicException('Only the local fixture provider is installed.');
        }
    }
}
