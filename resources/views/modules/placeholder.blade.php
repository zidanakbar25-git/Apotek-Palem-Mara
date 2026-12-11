@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
        $slot = request()->route('slot') ?? session('login_slot');
    @endphp

    <x-alert variant="success" icon="check">
        Berhasil login sebagai <strong>{{ $currentUser->role }}</strong> ({{ $currentUser->nama_lengkap }}) &bull;
        Username: <code>{{ $currentUser->username }}</code>.
    </x-alert>

    <div class="card">
        <div class="panel-header">
            <div class="flex items-center gap-3">
                <span
                    class="kpi-icon"
                    style="background: var(--color-tint); color: var(--color-primary-ink); width: 38px; height: 38px;"
                >
                    <x-icon :name="$moduleIcon" :size="19" />
                </span>
                <div>
                    <div class="panel-title">Halaman {{ $pageTitle }} — Berhasil Masuk ({{ $currentUser->role }})</div>
                    <div class="panel-sub">{{ $moduleSection }} &bull; Halaman kosong untuk pengujian hak akses.</div>
                </div>
            </div>

            <x-badge variant="success">Peran Aktif: {{ $currentUser->role }}</x-badge>
        </div>

        <div class="panel-body flex flex-col gap-3 text-[0.85rem]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-pharmacy-text">Peran yang diizinkan mengakses halaman ini:</span>
                @foreach ($allowedRoles as $allowedRole)
                    <x-badge :variant="$allowedRole === $currentUser->role ? 'success' : 'secondary'">
                        {{ $allowedRole }}
                    </x-badge>
                @endforeach
            </div>

            <div class="text-pharmacy-muted">
                Slot sesi tab ini: <code class="mono">{{ $slot }}</code> &bull;
                Pengguna dengan peran di luar daftar di atas akan ditolak (<code>403</code>) jika mengakses URL ini langsung.
            </div>
        </div>
    </div>
@endsection
