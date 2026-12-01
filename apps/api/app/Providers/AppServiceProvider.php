<?php

namespace App\Providers;

use App\Learning\FixtureProvider;
use App\Learning\LearningProvider;
use App\Learning\OpenAiProvider;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LearningProvider::class, fn () => match (config('learning.provider')) {
            'fixture' => new FixtureProvider,
            'openai' => new OpenAiProvider,
            default => throw new \LogicException('Unknown learning provider.'),
        });
    }

    public function boot(): void
    {
        if (! in_array(config('learning.provider'), ['fixture', 'openai'], true)) {
            throw new \LogicException('Unknown learning provider.');
        }
    }
}
