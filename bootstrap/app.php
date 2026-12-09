
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (Throwable $e, Request $request) {

            $esError419 = $e instanceof TokenMismatchException
                || ($e instanceof HttpException && $e->getStatusCode() === 419);

            if ($esError419) {
                Log::warning('DIAGNOSTICO ERROR 419 EJEGO', [
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),

                    'token_sent' =>
                        $request->filled('_token')
                        || $request->hasHeader('X-CSRF-TOKEN')
                        || $request->hasHeader('X-XSRF-TOKEN'),

                    'session_cookie' =>
                        $request->hasCookie(config('session.cookie')),

                    'sec_fetch_site' =>
                        $request->header('Sec-Fetch-Site'),
                ]);
            }

            return null;
        });

    })->create();
