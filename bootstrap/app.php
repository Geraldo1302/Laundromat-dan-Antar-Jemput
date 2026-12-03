<?php

use App\Exceptions\WorkflowException;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang Nginx / load balancer: set env TRUSTED_PROXIES=* (atau daftar IP dipisah koma).
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }

        $middleware->alias([
            'role' => EnsureRole::class,
            'auth.token' => AuthenticateApiToken::class,
        ]);

        // MODUL VI: security headers untuk semua response.
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Unggahan melebihi post_max_size PHP: tampilkan pesan jelas, bukan halaman error kosong.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Ukuran file terlalu besar. Unggah gambar maksimal 2 MB.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return back()->with('error', $message);
        });

        // Pelanggaran aturan alur bisnis -> 422 (API) atau kembali dengan pesan error (web).
        $exceptions->render(function (WorkflowException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        });
    })->create();

if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;