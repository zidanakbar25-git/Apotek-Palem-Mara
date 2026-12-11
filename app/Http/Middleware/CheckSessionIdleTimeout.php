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
     * Akhiri sesi otomatis apabila tidak ada aktivitas selama batas waktu (default 30 menit),
     * lalu lepaskan parameter rute `slot` agar tidak membebani tanda tangan method controller.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $slot = $route?->parameter('slot');

        if (is_string($slot) && $slot !== '') {
            $request->attributes->set('slot', $slot);
            $route->forgetParameter('slot');
        }

        if (Auth::check()) {
            $timeoutMinutes = (int) config('apotek.auth.idle_timeout_minutes', 30);
            $timeoutSeconds = $timeoutMinutes * 60;
            $lastActivity = $request->session()->get('last_activity_at');

            if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) >= $timeoutSeconds) {
                $activeSlot = $request->attributes->get('slot') ?? $request->session()->get('login_slot');

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if (is_string($activeSlot) && $activeSlot !== '') {
                    Cookie::queue(Cookie::forget('apm_s_'.$activeSlot, (string) config('session.path', '/'), config('session.domain')));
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
