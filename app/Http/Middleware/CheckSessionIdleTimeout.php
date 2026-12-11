<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionIdleTimeout
{
    /**
     * Akhiri sesi otomatis apabila tidak ada aktivitas selama batas waktu (default 30 menit).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $timeoutMinutes = (int) config('apotek.auth.idle_timeout_minutes', 30);
            $timeoutSeconds = $timeoutMinutes * 60;
            $lastActivity = $request->session()->get('last_activity_at');

            if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) >= $timeoutSeconds) {
                $slot = $request->route('slot') ?? $request->session()->get('login_slot');

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if (is_string($slot) && $slot !== '') {
                    Cookie::queue(Cookie::forget('apm_s_'.$slot, (string) config('session.path', '/'), config('session.domain')));
                }

                if ($request->expectsJson()) {
                    abort(401, "Sesi berakhir otomatis karena tidak aktif selama {$timeoutMinutes} menit.");
                }

                return redirect()
                    ->route('login')
                    ->with('warn', "Sesi berakhir otomatis karena tidak aktif selama {$timeoutMinutes} menit.");
            }

            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }
}
