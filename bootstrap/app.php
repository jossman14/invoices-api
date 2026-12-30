<?php

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
        // Pesan bawaan membocorkan nama kelas model.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Resource not found.'], 404)
            : null);
        // Dua permintaan bersamaan dapat lolos validasi "unique"; indeks database yang menahannya.
        $exceptions->render(fn (UniqueConstraintViolationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Resource already exists.'], 409)
            : null);
    })->create();
