<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
            'admin.secure' => \App\Http\Middleware\AdminSecurity::class,
            'verified.ifneeded' => \App\Http\Middleware\VerifiedIfRequired::class,
        ]);
        $middleware->web(prepend: [\App\Http\Middleware\StagingLock::class, \App\Http\Middleware\CanonicalHost::class]);
        $middleware->prepend(\App\Http\Middleware\CleanUrls::class);
        $middleware->validateCsrfTokens(except: ['deploy/finish', 'autopilot/tick', 'api/teams/*']);
        $middleware->web(append: [\App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\SecurityHeaders::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(fn ($request) => $request->user()?->homeRoute() ?? '/');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
