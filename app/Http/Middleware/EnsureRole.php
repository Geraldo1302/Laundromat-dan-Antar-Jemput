<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MODUL V — RBAC. Pemakaian: ->middleware('role:admin,staff')
 * Guest dialihkan ke login (web) / 401 (API); role salah -> 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest(route('login'));
        }

        $allowed = array_map(fn (string $r) => Role::from($r), $roles);

        abort_unless($user->hasRole(...$allowed), 403, 'Anda tidak memiliki hak akses ke halaman ini.');

        return $next($request);
    }
}
