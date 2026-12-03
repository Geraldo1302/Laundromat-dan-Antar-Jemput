<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Mencegah halaman ditampilkan melalui iframe
        $response->headers->set(
            'X-Frame-Options',
            'DENY'
        );

        // Mencegah MIME type sniffing
        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        // Mengatur kebijakan referer
        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        // Membatasi penggunaan fitur browser
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(self)'
        );

        // HSTS hanya untuk HTTPS di production
        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        // Content Security Policy
        // Tetap aktif meskipun Vite dev-server berjalan.
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: blob: https://*.tile.openstreetmap.org",
            "connect-src 'self' https://nominatim.openstreetmap.org",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        // Izinkan koneksi Vite HMR saat development
        if (app()->environment('local') && Vite::isRunningHot()) {
            $viteUrl = parse_url(
                file_get_contents(public_path('hot'))
            );

            if (! empty($viteUrl['host'])) {
                $viteOrigin = ($viteUrl['scheme'] ?? 'http')
                    . '://'
                    . $viteUrl['host'];

                $csp[] = "connect-src 'self' https://nominatim.openstreetmap.org {$viteOrigin} ws://{$viteUrl['host']}";
                $csp[] = "script-src 'self' 'unsafe-eval' {$viteOrigin}";
                $csp[] = "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com {$viteOrigin}";
            }
        }

        $response->headers->set(
            'Content-Security-Policy',
            implode('; ', $csp)
        );

        return $response;
    }
}
