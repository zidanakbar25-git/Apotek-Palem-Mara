@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $slot = request()->route('slot') ?? session('login_slot');
    @endphp

    <x-alert variant="success" icon="check">
        Berhasil login sebagai <strong>{{ $user->role }}</strong> ({{ $user->nama_lengkap }}) &bull; Username:
        <code>{{ $user->username }}</code>.
    </x-alert>

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Halaman {{ $pageTitle }} — Berhasil Masuk ({{ $user->role }})</div>
                <div class="panel-sub">
                    Halaman ini masih kosong (tahap fokus akun, multi-session, dan hak akses).
                </div>
            </div>

            <x-badge variant="success">Peran Aktif: {{ $user->role }}</x-badge>
        </div>

        <div class="panel-body flex flex-col gap-3 text-[0.85rem]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-pharmacy-text">Peran yang diizinkan mengakses halaman ini:</span>
                @foreach ($allowedRoles as $allowedRole)
                    <x-badge :variant="$allowedRole === $user->role ? 'success' : 'secondary'">
                        {{ $allowedRole }}
                    </x-badge>
                @endforeach
            </div>

            <div class="text-pharmacy-muted">
                Slot sesi tab ini: <code class="mono">{{ $slot }}</code> &bull;
                Akun lain dapat masuk bersamaan pada tab berbeda melalui halaman login.
            </div>
        </div>
    </div>
@endsection
