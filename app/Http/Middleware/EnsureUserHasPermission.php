<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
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
            $slot = $request->attributes->get('slot') ?? $request->route('slot') ?? $request->session()->get('login_slot');

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if (is_string($slot) && $slot !== '') {
                Cookie::queue(Cookie::forget('apm_s_'.$slot, (string) config('session.path', '/'), config('session.domain')));
            }

            return redirect()
                ->route('login')
                ->with('error', 'Sesi tidak valid atau akun sedang nonaktif.');
        }

        if (! $user->hasPermission($permission)) {
            abort(403, "Akses ditolak untuk peran {$user->role}.");
        }

        return $next($request);
    }
}
