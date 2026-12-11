<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Tampilkan halaman masuk sistem.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Proses autentikasi petugas dengan slot session terisolasi per akun.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(
            [
                'username' => ['required', 'string'],
                'password' => ['required', 'string'],
            ],
            [
                'username.required' => 'Username dan kata sandi wajib diisi.',
                'password.required' => 'Username dan kata sandi wajib diisi.',
            ]
        );

        $username = trim($credentials['username']);
        $throttleKey = $this->throttleKey($username, $request);
        $maxAttempts = (int) config('apotek.auth.login_max_attempts', 5);
        $decayMinutes = (int) config('apotek.auth.login_decay_minutes', 15);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = max(1, (int) ceil($seconds / 60));

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => "Terlalu banyak percobaan masuk gagal. Silakan coba lagi dalam {$minutes} menit.",
                ]);
        }

        /** @var User|null $user */
        $user = User::query()->where('username', $username)->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password) || ! $user->isActive()) {
            RateLimiter::hit($throttleKey, $decayMinutes * 60);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Username atau kata sandi tidak sesuai, atau akun sedang nonaktif.',
                ]);
        }

        RateLimiter::clear($throttleKey);

        [$slot, $slotCookie] = $this->createIsolatedSlotSession($user);

        return redirect()
            ->route($user->defaultRouteName(), ['slot' => $slot])
            ->withCookie($slotCookie);
    }

    /**
     * Akhiri sesi petugas pada slot aktif.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $slot = $request->attributes->get('slot') ?? $request->route('slot') ?? $request->session()->get('login_slot');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (is_string($slot) && $slot !== '') {
            Cookie::queue(Cookie::forget('apm_s_'.$slot, (string) config('session.path', '/'), config('session.domain')));
        }

        return redirect()
            ->route('login')
            ->with('warn', 'Anda telah keluar dari sistem.');
    }

    /**
     * Perbarui kata sandi milik petugas yang sedang masuk.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'current_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:4', 'confirmed'],
            ],
            [
                'current_password.required' => 'Kata sandi lama wajib diisi.',
                'new_password.required' => 'Kata sandi baru wajib diisi.',
                'new_password.min' => 'Kata sandi baru minimal 4 karakter.',
                'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak sesuai.',
            ]
        );

        /** @var User $user */
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->with('error', 'Kata sandi lama tidak sesuai.');
        }

        $user->update([
            'password' => $validated['new_password'],
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Buat sesi terisolasi untuk satu akun/tab dan kembalikan slot serta cookie-nya.
     *
     * @return array{0: string, 1: \Symfony\Component\HttpFoundation\Cookie}
     */
    protected function createIsolatedSlotSession(User $user): array
    {
        $slot = Str::lower(Str::random(10));
        $cookieName = 'apm_s_'.$slot;
        $cookiePath = (string) config('session.path', '/');

        $handler = app('session')->driver()->getHandler();
        $slotHandler = method_exists($handler, 'setExists') ? (clone $handler)->setExists(false) : $handler;

        $slotStore = new Store(
            $cookieName,
            $slotHandler,
            Str::random(40),
            (string) config('session.serialization', 'php')
        );
        $slotStore->put(Auth::guard('web')->getName(), $user->getAuthIdentifier());
        $slotStore->put('last_activity_at', now()->timestamp);
        $slotStore->put('login_slot', $slot);
        $slotStore->put('_token', Str::random(40));
        $slotStore->flash('success', "Berhasil login sebagai {$user->role} ({$user->nama_lengkap}).");
        $slotStore->save();

        $cookie = cookie(
            name: $cookieName,
            value: $slotStore->getId(),
            minutes: (int) config('session.lifetime', 120),
            path: $cookiePath,
            domain: config('session.domain'),
            secure: config('session.secure'),
            httpOnly: (bool) config('session.http_only', true),
            raw: false,
            sameSite: config('session.same_site', 'lax'),
        );

        return [$slot, $cookie];
    }

    protected function throttleKey(string $username, Request $request): string
    {
        return Str::transliterate(Str::lower($username).'|'.$request->ip());
    }
}
