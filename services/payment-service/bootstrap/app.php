<?php

declare(strict_types=1);

use App\Http\Middleware\AssignCorrelationId;
use App\Support\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        then: function (): void {
            Route::middleware([AssignCorrelationId::class])
                ->prefix('internal/v1')
                ->group(base_path('routes/internal.php'));
        },
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'api/v1/*',
            'internal/v1/*',
            'webhooks/*',
            'health',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->is('internal/*') && ! $request->is('webhooks/*') && ! $request->is('health')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return ApiResponse::error('Validation failed.', $exception->errors(), 422);
            }

            if ($exception instanceof NotFoundHttpException) {
                return ApiResponse::error('Resource not found.', null, 404);
            }

            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : 500;

            $message = $exception instanceof HttpExceptionInterface
                ? ($exception->getMessage() ?: 'Request failed.')
                : 'Internal server error.';

            if ($status >= 500 && ! config('app.debug')) {
                $message = 'Internal server error.';
            }

            return ApiResponse::error($message, null, $status);
        });
    })->create();
