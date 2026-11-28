<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php', apiPrefix: 'api/v1', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware) {})
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->report(function (Throwable $error) {
            // SQL bindings and provider error messages may contain learner text.
            Log::error('Request or job failed', ['type' => get_class($error)]);
        })->stop();
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);
    })->create();
