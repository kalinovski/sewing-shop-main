<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        then: function (): void {
            require __DIR__.'/../routes/manager.php';
        },
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Language prefix (/de, /fr, ...) before routing, see SetLocaleFromUrl.
        $middleware->prepend(\App\Http\Middleware\SetLocaleFromUrl::class);

        // "Сайт закрыт" in the manager: coming-soon page for everyone without a preview link.
        $middleware->appendToGroup('web', \App\Http\Middleware\SiteClosedGate::class);

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'sales' => \App\Http\Middleware\EnsureSalesEnabled::class,
            'shop' => \App\Http\Middleware\SetCurrentShop::class,
            'bots' => \App\Http\Middleware\BlockBots::class,
        ]);

        // Mail apps' one-click "Unsubscribe" posts here without a CSRF token (RFC 8058).
        $middleware->validateCsrfTokens(except: ['newsletter/unsubscribe/*']);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('manager') || $request->is('manager/*')
            ? '/manager/login'
            : route('login'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->is('manager') || $request->is('manager/*')
            ? '/manager'
            : route('account.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('manager/api/*') || $request->expectsJson(),
        );
    })->create();
