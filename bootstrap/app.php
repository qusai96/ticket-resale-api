<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request): ?string {
            if ($request->is('api/*')) {
                return null;
            }

            return '/login';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $apiError = static function (
            string $message,
            string $errorCode,
            int $status,
            array $errors = []
        ) {
            $payload = [
                'message' => $message,
                'error_code' => $errorCode,
            ];

            if ($errors !== []) {
                $payload['errors'] = $errors;
            }

            return response()->json($payload, $status);
        };

        $exceptions->render(function (ValidationException $exception, Request $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(
                    message: 'Validation failed.',
                    errorCode: 'VALIDATION_ERROR',
                    status: 422,
                    errors: $exception->errors()
                );
            }

            return null;
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                    'error_code' => 'UNAUTHENTICATED',
                ], 401);
            }

            return null;
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(
                    message: 'Resource not found.',
                    errorCode: 'RESOURCE_NOT_FOUND',
                    status: 404
                );
            }

            return null;
        });

        $exceptions->render(function (Throwable $exception, Request $request) use ($apiError) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ValidationException || $exception instanceof AuthenticationException) {
                return null;
            }

            return $apiError(
                message: 'Something went wrong. Please try again later.',
                errorCode: 'INTERNAL_SERVER_ERROR',
                status: 500
            );
        });
    })->create();
