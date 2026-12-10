<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Http\Resources\Api\V1\Envelope;
use App\Services\GraphService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('profile.edit'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // docs/14: semua galat `/api/v1` berupa amplop `{"error":{"code","message"}}`, tidak pernah HTML,
        // redirect, atau detail internal. Pelaporan ke log tetap berjalan seperti biasa (docs/15).
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/v1', 'api/v1/*')) {
                return null;
            }
            $bahasa = $request->query('bahasa');
            App::setLocale(is_string($bahasa) && in_array($bahasa, GraphService::LOCALES, true) ? $bahasa : 'id');

            return match (true) {
                $e instanceof ValidationException => Envelope::error('validation_failed', __('api.errors.validation_failed'), 422, ['fields' => $e->errors()]),
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => Envelope::error('not_found', __('api.errors.not_found'), 404),
                $e instanceof MethodNotAllowedHttpException => Envelope::error('method_not_allowed', __('api.errors.method_not_allowed'), 405, [], $e->getHeaders()),
                $e instanceof ThrottleRequestsException => Envelope::error('too_many_requests', __('api.errors.too_many_requests'), 429, [], $e->getHeaders()),
                $e instanceof HttpExceptionInterface && $e->getStatusCode() < 500 => Envelope::error('http_error', __('api.errors.http_error'), $e->getStatusCode(), [], $e->getHeaders()),
                default => Envelope::error('server_error', __('api.errors.server_error'), 500),
            };
        });
    })->create();
