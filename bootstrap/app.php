<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureDeviceActive;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: null,
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['feature' => EnsureFeatureEnabled::class, 'device.active' => EnsureDeviceActive::class]);
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = match (true) {
                $exception instanceof ValidationException => 422,
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };

            $code = match ($status) {
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                419 => 'session_expired',
                422 => 'validation_failed',
                429 => 'too_many_requests',
                default => $status >= 500 ? 'server_error' : 'request_failed',
            };

            $message = match ($status) {
                401 => 'Please sign in to continue.',
                403 => 'You do not have permission to do that.',
                404 => 'We could not find what you asked for.',
                419 => 'Your session has expired. Please try again.',
                422 => 'Please check the information and try again.',
                429 => 'Too many requests. Please wait a moment and try again.',
                default => $status >= 500 ? 'Something went wrong. Please try again.' : 'We could not complete that request.',
            };

            return response()->json([
                'message' => $message,
                'code' => $code,
                'errors' => $exception instanceof ValidationException ? $exception->errors() : [],
            ], $status);
        });
    })->create();
