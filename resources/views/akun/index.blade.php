@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
    @endphp

    @if ($errors->any())
        <x-alert variant="danger" icon="alert">
            <div class="font-bold mb-1">Gagal memproses data akun:</div>
            <ul class="list-disc pl-4 m-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Daftar Akun Petugas</div>
                <div class="panel-sub">Hanya Apoteker yang dapat menambah, mengubah, menonaktifkan, dan mereset sandi akun.</div>
            </div>

            <button
                type="button"
                class="btn btn-primary btn-sm shrink-0"
                id="openCreateUserBtn"
                data-open-modal="createUserModal"
            >
                <x-icon name="plus" :size="15" />
                Tambah Akun
            </button>
        </div>

        <div class="px-5 py-3 border-b border-pharmacy-border bg-pharmacy-bg">
            <form method="GET" action="{{ route('akun.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    class="input-field"
                    style="min-height: 36px; width: 210px;"
                    placeholder="Cari nama atau username..."
                    aria-label="Cari nama atau username"
                />

                <select name="role" class="input-field" style="min-height: 36px; width: 140px;" aria-label="Filter peran">
                    <option value="">Semua Peran</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption }}" @selected($roleFilter === $roleOption)>{{ $roleOption }}</option>
                    @endforeach
                </select>

                <select name="status" class="input-field" style="min-height: 36px; width: 135px;" aria-label="Filter status">
                    <option value="">Semua Status</option>
                    <option value="Aktif" @selected($statusFilter === 'Aktif')>Aktif</option>
                    <option value="Nonaktif" @selected($statusFilter === 'Nonaktif')>Nonaktif</option>
                </select>

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

                @if ($search !== '' || $roleFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('akun.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Status (Toggle)</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $account)
                        @php
                            $isSelf = $account->id_user === $currentUser->id_user;
                            $roleBadgeVariant = match ($account->role) {
                                'Apoteker' => 'success',
                                'Owner' => 'info',
                                'Staff' => 'warning',
                                default => 'secondary',
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="font-bold text-pharmacy-text flex items-center gap-2">
                                    <span>{{ $account->nama_lengkap }}</span>
                                    @if ($isSelf)
                                        <x-badge variant="info">Anda</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="mono font-semibold text-pharmacy-text">{{ $account->username }}</td>
                            <td class="text-pharmacy-muted">{{ $account->email ?: '—' }}</td>
                            <td>
                                <x-badge :variant="$roleBadgeVariant">{{ $account->role }}</x-badge>
                            </td>
                            <td>
                                <form
                                    method="POST"
                                    action="{{ route('akun.toggle-status', $account) }}"
                                    class="inline-flex items-center gap-2"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="toggle-switch {{ $account->isActive() ? 'is-active' : '' }}"
                                        role="switch"
                                        aria-checked="{{ $account->isActive() ? 'true' : 'false' }}"
                                        aria-label="Ubah status akun {{ $account->nama_lengkap }}"
                                        title="{{ $isSelf ? 'Akun sendiri tidak dapat dinonaktifkan' : ($account->isActive() ? 'Klik untuk nonaktifkan akun' : 'Klik untuk aktifkan akun') }}"
                                        @disabled($isSelf)
                                    >
                                        <span class="toggle-knob"></span>
                                    </button>
                                    <x-badge :variant="$account->isActive() ? 'success' : 'muted'">
                                        {{ $account->status }}
                                    </x-badge>
                                </form>
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-xs js-edit-user-btn"
                                        data-action="{{ route('akun.update', $account) }}"
                                        data-nama="{{ $account->nama_lengkap }}"
                                        data-username="{{ $account->username }}"
                                        data-email="{{ $account->email ?? '' }}"
                                        data-role="{{ $account->role }}"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-tint btn-xs js-reset-password-btn"
                                        data-action="{{ route('akun.reset-password', $account) }}"
                                        data-nama="{{ $account->nama_lengkap }}"
                                        data-username="{{ $account->username }}"
                                    >
                                        Reset Sandi
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-pharmacy-muted">
                                Tidak ada akun yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah Akun --}}
    <x-modal id="createUserModal" title="Tambah Akun Petugas" maxWidth="460px">
        <form method="POST" action="{{ route('akun.store') }}" class="flex flex-col gap-3">
            @csrf

            <div class="form-group mb-0">
                <label for="create_nama_lengkap">Nama Lengkap</label>
                <input
                    type="text"
                    id="create_nama_lengkap"
                    name="nama_lengkap"
                    value="{{ old('nama_lengkap') }}"
                    class="input-field"
                    placeholder="Contoh: Apt. Sari Dewi, S.Farm"
                    required
                />
            </div>

            <div class="form-group mb-0">
                <label for="create_username">Username</label>
                <input
                    type="text"
                    id="create_username"
                    name="username"
                    value="{{ old('username') }}"
                    class="input-field"
                    placeholder="Contoh: kasir2"
                    required
                />
                <span class="form-hint">Harus unik, hanya huruf, angka, tanda hubung, atau garis bawah.</span>
            </div>

            <div class="form-group mb-0">
                <label for="create_email">Email (Opsional)</label>
                <input
                    type="email"
                    id="create_email"
                    name="email"
                    value="{{ old('email') }}"
                    class="input-field"
                    placeholder="nama@apotekpalemmara.id"
                />
            </div>

            <div class="form-group mb-0">
                <label for="create_role">Peran</label>
                <select id="create_role" name="role" class="input-field" required>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption }}" @selected(old('role', 'Kasir') === $roleOption)>
                            {{ $roleOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group mb-0">
                <label for="create_password">Kata Sandi Awal</label>
                <input
                    type="password"
                    id="create_password"
                    name="password"
                    class="input-field"
                    minlength="4"
                    required
                />
                <span class="form-hint">Minimal 4 karakter. Status akun baru otomatis Aktif.</span>
            </div>

            <div class="form-group mb-0">
                <label for="create_password_confirmation">Konfirmasi Kata Sandi Awal</label>
                <input
                    type="password"
                    id="create_password_confirmation"
                    name="password_confirmation"
                    class="input-field"
                    minlength="4"
                    required
                />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-outline btn-sm" data-close-modal="createUserModal">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm">
                    Simpan Akun
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Edit Akun --}}
    <x-modal id="editUserModal" title="Ubah Data Akun" maxWidth="460px">
        <form id="editUserForm" method="POST" action="" class="flex flex-col gap-3">
            @csrf
            @method('PUT')

            <div class="form-group mb-0">
                <label for="edit_nama_lengkap">Nama Lengkap</label>
                <input
                    type="text"
                    id="edit_nama_lengkap"
                    name="nama_lengkap"
                    class="input-field"
                    required
                />
            </div>

            <div class="form-group mb-0">
                <label for="edit_username">Username</label>
                <input
                    type="text"
                    id="edit_username"
                    name="username"
                    class="input-field mono"
                    style="background: var(--color-bg);"
                    readonly
                />
                <span class="form-hint">Username bersifat tetap dan tidak dapat diubah setelah akun dibuat.</span>
            </div>

            <div class="form-group mb-0">
                <label for="edit_email">Email (Opsional)</label>
                <input
                    type="email"
                    id="edit_email"
                    name="email"
                    class="input-field"
                />
            </div>

            <div class="form-group mb-0">
                <label for="edit_role">Peran</label>
                <select id="edit_role" name="role" class="input-field" required>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption }}">{{ $roleOption }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-outline btn-sm" data-close-modal="editUserModal">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Reset Kata Sandi --}}
    <x-modal id="resetPasswordModal" title="Reset Kata Sandi Petugas" maxWidth="440px">
        <form id="resetPasswordForm" method="POST" action="" class="flex flex-col gap-3">
            @csrf
            @method('PUT')

            <div class="p-3 rounded-lg border border-pharmacy-border bg-pharmacy-bg text-[0.82rem]">
                Reset kata sandi untuk akun <strong id="resetTargetName">-</strong>
                (<code id="resetTargetUsername" class="mono">-</code>).
            </div>

            <div class="form-group mb-0">
                <label for="reset_password">Kata Sandi Baru</label>
                <input
                    type="password"
                    id="reset_password"
                    name="password"
                    class="input-field"
                    minlength="4"
                    required
                />
                <span class="form-hint">Minimal 4 karakter.</span>
            </div>

            <div class="form-group mb-0">
                <label for="reset_password_confirmation">Konfirmasi Kata Sandi Baru</label>
                <input
                    type="password"
                    id="reset_password_confirmation"
                    name="password_confirmation"
                    class="input-field"
                    minlength="4"
                    required
                />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-outline btn-sm" data-close-modal="resetPasswordModal">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm">
                    Reset Sandi
                </button>
            </div>
        </form>
    </x-modal>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const editForm = document.getElementById('editUserForm');
            const editNama = document.getElementById('edit_nama_lengkap');
            const editUsername = document.getElementById('edit_username');
            const editEmail = document.getElementById('edit_email');
            const editRole = document.getElementById('edit_role');

            document.querySelectorAll('.js-edit-user-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!editForm) return;
                    editForm.action = btn.getAttribute('data-action') || '';
                    if (editNama) editNama.value = btn.getAttribute('data-nama') || '';
                    if (editUsername) editUsername.value = btn.getAttribute('data-username') || '';
                    if (editEmail) editEmail.value = btn.getAttribute('data-email') || '';
                    if (editRole) editRole.value = btn.getAttribute('data-role') || 'Kasir';
                    window.openModal?.('editUserModal');
                });
            });

            const resetForm = document.getElementById('resetPasswordForm');
            const resetTargetName = document.getElementById('resetTargetName');
            const resetTargetUsername = document.getElementById('resetTargetUsername');

            document.querySelectorAll('.js-reset-password-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!resetForm) return;
                    resetForm.action = btn.getAttribute('data-action') || '';
                    if (resetTargetName) resetTargetName.textContent = btn.getAttribute('data-nama') || '-';
                    if (resetTargetUsername) resetTargetUsername.textContent = btn.getAttribute('data-username') || '-';
                    window.openModal?.('resetPasswordModal');
                });
            });
        });
    </script>
@endpush
