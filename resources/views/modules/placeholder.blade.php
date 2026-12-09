@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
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
                    <div class="panel-title">{{ $pageTitle }}</div>
                    <div class="panel-sub">{{ $moduleSection }} &bull; {{ $pageSubtitle }}</div>
                </div>
            </div>

            <x-badge variant="secondary">Peran: {{ auth()->user()->role }}</x-badge>
        </div>

        <div class="panel-body">
            <div class="empty-state">
                <div
                    class="w-12 h-12 rounded-xl flex items-center justify-center border border-pharmacy-border"
                    style="background: var(--color-bg); color: var(--color-primary-ink);"
                >
                    <x-icon :name="$moduleIcon" :size="22" />
                </div>
                <div class="font-bold text-pharmacy-text text-[0.92rem]">
                    Kerangka Layout Modul {{ $pageTitle }} Siap Digunakan
                </div>
                <p class="max-w-lg text-pharmacy-muted">
                    Halaman ini sudah mewarisi layout utama <code>layouts.app</code> lengkap dengan sidebar responsif,
                    topbar waktu &amp; shift WIB, pengatur sesi 30 menit, modal standar, notifikasi toast, serta seluruh
                    token warna dan komponen UI Apotek Palem Mara.
                </p>
            </div>
        </div>
    </div>
@endsection
