<?php

declare(strict_types=1);

use App\Support\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'api/v1/*',
            'health',
            'metrics',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->is('health') && ! $request->is('metrics')) {
                return null;
            }

            if ($exception instanceof NotFoundHttpException) {
                return ApiResponse::error('Route not found.', null, 404);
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
