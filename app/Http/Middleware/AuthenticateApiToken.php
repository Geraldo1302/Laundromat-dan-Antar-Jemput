<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * MODUL IV/V — Autentikasi API berbasis Bearer token (mirip Sanctum, tanpa paket tambahan).
 * Token di database disimpan sebagai hash SHA-256, token asli hanya diketahui klien.
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();

        if (! $plain) {
            return $this->unauthenticated();
        }

        $token = ApiToken::with('user')->where('token', hash('sha256', $plain))->first();

        if (! $token || $token->isExpired() || ! $token->user?->is_active) {
            return $this->unauthenticated();
        }

        // Hindari write di setiap request: perbarui paling sering 1x/menit.
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        Auth::setUser($token->user);
        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }

    private function unauthenticated(): Response
    {
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }
}
