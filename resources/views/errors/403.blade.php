@extends('layouts.guest')

@section('title', 'Akses Ditolak (403)')

@section('content')
    <div class="min-h-screen flex items-center justify-center p-6" style="background: var(--color-bg);">
        <div class="card max-w-md w-full p-6 text-center flex flex-col items-center gap-4">
            <div
                class="w-12 h-12 rounded-xl flex items-center justify-center border border-pharmacy-border"
                style="background: #FEE2E2; color: var(--color-danger);"
            >
                <x-icon name="shield" :size="24" />
            </div>

            <div>
                <h1 class="text-[1.15rem] font-extrabold text-pharmacy-text">403 — Akses Ditolak</h1>
                <p class="mt-1 text-[0.85rem] text-pharmacy-muted">
                    {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
                </p>
            </div>

            @php
                $user = auth()->user();
                $slot = request()->attributes->get('slot') ?? request()->route('slot') ?? session('login_slot');
                $backUrl = ($user && $slot)
                    ? route($user->defaultRouteName(), ['slot' => $slot])
                    : route('login');
            @endphp

            <a href="{{ $backUrl }}" class="btn btn-primary btn-sm">
                Kembali ke Halaman Utama
            </a>
        </div>
    </div>
@endsection
