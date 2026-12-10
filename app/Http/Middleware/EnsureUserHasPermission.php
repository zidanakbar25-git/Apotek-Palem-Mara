<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Pastikan pengguna aktif dan memiliki izin untuk mengakses rute yang diminta.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isActive()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Sesi tidak valid atau akun sedang nonaktif.');
        }

        if (! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                abort(403, "Akses menu ditolak untuk peran {$user->role}.");
            }

            return redirect()
                ->route($user->defaultRouteName())
                ->with('error', "Akses menu ditolak untuk peran {$user->role}.");
        }

        return $next($request);
    }
}
