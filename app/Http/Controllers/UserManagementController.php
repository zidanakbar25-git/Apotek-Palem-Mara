<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Akun\ResetUserPasswordRequest;
use App\Http\Requests\Akun\StoreUserRequest;
use App\Http\Requests\Akun\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * Tampilkan daftar akun petugas beserta filter dan aksi manajemen.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', '');
        $statusFilter = (string) $request->query('status', '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '', fn ($query) => $query->where('role', $roleFilter))
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->orderByRaw("CASE WHEN status = 'Aktif' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap')
            ->get();

        $summary = [
            'total' => User::query()->count(),
            'aktif' => User::query()->where('status', 'Aktif')->count(),
            'nonaktif' => User::query()->where('status', 'Nonaktif')->count(),
        ];

        return view('akun.index', [
            'pageTitle' => 'Kelola Akun & Peran',
            'pageSubtitle' => 'Pengelolaan akun petugas, hak akses peran, aktivasi, dan reset kata sandi.',
            'users' => $users,
            'roles' => Role::values(),
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'summary' => $summary,
        ]);
    }

    /**
     * Simpan akun petugas baru dengan status awal Aktif.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'username' => trim($validated['username']),
            'email' => isset($validated['email']) && trim((string) $validated['email']) !== ''
                ? trim((string) $validated['email'])
                : null,
            'role' => $validated['role'],
            'password' => $validated['password'],
            'status' => 'Aktif',
        ]);

        return redirect()
            ->route('akun.index')
            ->with('success', "Akun {$user->nama_lengkap} ({$user->role}) berhasil ditambahkan.");
    }

    /**
     * Perbarui nama, username, email, dan peran akun petugas.
     */
    public function update(UpdateUserRequest $request, string $slot, User $user): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id_user === $user->id_user && $validated['role'] !== Role::APOTEKER->value) {
            return redirect()
                ->route('akun.index')
                ->with('error', 'Peran akun Apoteker yang sedang Anda gunakan tidak dapat diturunkan.');
        }

        $user->update([
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'username' => trim($validated['username']),
            'email' => isset($validated['email']) && trim((string) $validated['email']) !== ''
                ? trim((string) $validated['email'])
                : null,
            'role' => $validated['role'],
        ]);

        return redirect()
            ->route('akun.index')
            ->with('success', "Data akun {$user->nama_lengkap} berhasil diperbarui.");
    }

    /**
     * Aktifkan atau nonaktifkan akun petugas tanpa menghapus data/riwayat.
     */
    public function toggleStatus(Request $request, string $slot, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id_user === $user->id_user) {
            return redirect()
                ->route('akun.index')
                ->with('error', 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.');
        }

        $nextStatus = $user->isActive() ? 'Nonaktif' : 'Aktif';
        $user->update(['status' => $nextStatus]);

        $label = $nextStatus === 'Aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('akun.index')
            ->with('success', "Akun {$user->nama_lengkap} berhasil {$label}.");
    }

    /**
     * Reset kata sandi akun petugas oleh Apoteker.
     */
    public function resetPassword(ResetUserPasswordRequest $request, string $slot, User $user): RedirectResponse
    {
        $user->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('akun.index')
            ->with('success', "Kata sandi untuk {$user->nama_lengkap} berhasil direset.");
    }
}
