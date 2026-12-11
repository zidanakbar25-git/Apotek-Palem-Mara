<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ResolveSlotSession
{
    /**
     * Isolasi cookie dan path session per slot akun pada rute `/s/{slot}/...`
     * sehingga beberapa akun dapat masuk bersamaan di browser yang sama.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (preg_match('#^s/([A-Za-z0-9_-]{6,32})(?:/|$)#', $request->path(), $matches) === 1) {
            $slot = $matches[1];
            $cookieName = 'apm_s_'.$slot;

            URL::defaults(['slot' => $slot]);

            $isActingAsInTests = app()->runningUnitTests()
                && ! $request->cookies->has($cookieName)
                && Auth::hasUser();

            if (! $isActingAsInTests) {
                config([
                    'session.cookie' => $cookieName,
                ]);

                if (app()->bound('session')) {
                    $sessionManager = app('session');
                    foreach ($sessionManager->getDrivers() as $driver) {
                        $driver->setName($cookieName);
                    }
                }

                Auth::forgetGuards();
            }
        }

        return $next($request);
    }
}
