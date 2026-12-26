<?php

use App\Exceptions\DomainException;
use App\Http\Middleware\EnsureSessionClient;
use App\Http\Middleware\SetCurrentFamily;
use App\Http\Responses\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Pages are the web SPA: guests hitting a session-only route go to its login page.
        $middleware->redirectGuestsTo('/login');

        // The web SPA logs in with the session cookie on /api (Sanctum stateful domains).
        $middleware->statefulApi();
        $middleware->validateCsrfTokens(except: ['telegram/webhook']);

        $middleware->alias([
            'session.client' => EnsureSessionClient::class,
            'family' => SetCurrentFamily::class,
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // The tenant must be known before route model binding queries family-scoped models.
        $middleware->prependToPriorityList(SubstituteBindings::class, SetCurrentFamily::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'telegram/webhook') || $request->expectsJson(),
        );

        // REST API: Indonesian error bodies, business rules carry their rule id.
        $exceptions->render(fn (Throwable $e, Request $request) => (new ApiExceptionRenderer)->render($e, $request));

        // Business-rule violations outside /api (Fortify's session routes): the same JSON body.
        $exceptions->render(fn (DomainException $e) => response()->json([
            'message' => $e->userMessage(),
            'errors' => [$e->field() ?? 'general' => [$e->userMessage()]],
        ], $e->status()));
    })->create();
