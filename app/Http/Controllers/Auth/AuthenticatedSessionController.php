<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Tampilkan halaman masuk sistem.
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return redirect()->route($user->defaultRouteName());
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi petugas menggunakan username dan kata sandi.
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

        $authenticated = Auth::attempt([
            'username' => trim($credentials['username']),
            'password' => $credentials['password'],
            'is_active' => true,
        ]);

        if (! $authenticated) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Username atau kata sandi tidak sesuai, atau akun sedang nonaktif.',
                ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        return redirect()
            ->intended(route($user->defaultRouteName()))
            ->with('success', "Selamat datang, {$user->name}.");
    }

    /**
     * Akhiri sesi petugas yang sedang masuk.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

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
}
