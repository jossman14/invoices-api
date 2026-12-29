<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        // Tanpa grup "web": API ini tidak memakai sesi maupun cookie.
        then: fn () => Route::get('/', fn () => [
            'name' => config('app.name'),
            'message' => 'API faktur. Lihat README dan docs/openapi.yaml untuk dokumentasi.',
        ]),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->throttleApi();
        // Tidak ada halaman login: klien tanpa token selalu mendapat 401 JSON.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
