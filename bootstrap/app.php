<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RestrictDemoAccount;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Derrière un répartiteur de charge (AWS), l'adresse IP et le HTTPS viennent des en-têtes X-Forwarded-*.
        $proxies = (string) env('TRUSTED_PROXIES', ''); // @phpstan-ignore larastan.noEnvCallsOutsideOfConfig
        $middleware->trustProxies(at: $proxies === '*' ? '*' : array_filter(explode(',', $proxies)));

        $middleware->web(append: [
            SecurityHeaders::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            RestrictDemoAccount::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pages d'erreur de l'application (403, 404, 500, 503) ; en mode débogage, on garde les détails de Laravel.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'Votre session a expiré. Réessayez.']);

                return back();
            }

            if (app()->hasDebugModeEnabled() || ! in_array($status, [403, 404, 500, 503], true)) {
                return $response;
            }

            // Seuls les refus voulus (politiques) ont un message lisible ; une erreur serveur n'en révèle aucun.
            $message = $status === 403 && $exception instanceof HttpExceptionInterface && $exception->getMessage() !== ''
                ? $exception->getMessage()
                : null;

            return Inertia::render('error', ['status' => $status, 'message' => $message])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
