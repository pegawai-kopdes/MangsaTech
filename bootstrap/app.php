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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->redirectUsersTo(fn ($request) => $request->user()?->keanggotaanAktif()?->peran === 'pekerja'
            ? route('worker.dashboard')
            : route('dashboard'));

        $middleware->alias(['peran' => \App\Http\Middleware\EnsurePeran::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
