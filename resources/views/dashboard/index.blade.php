@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $brandSwatches = [
            ['name' => 'Emerald Pharmacy', 'role' => 'Primary', 'hex' => '#0F8A43', 'token' => '--color-primary'],
            ['name' => 'Deep Forest', 'role' => 'Primary Hover', 'hex' => '#0B6B34', 'token' => '--color-primary-hover'],
            ['name' => 'Mint Facade', 'role' => 'Secondary', 'hex' => '#63B09A', 'token' => '--color-secondary'],
            ['name' => 'Pastel Mint', 'role' => 'Soft Tint', 'hex' => '#D8ECD9', 'token' => '--color-tint'],
            ['name' => 'Off-White Mint', 'role' => 'Background', 'hex' => '#F6FAF7', 'token' => '--color-bg'],
            ['name' => 'Pure White', 'role' => 'Surface', 'hex' => '#FFFFFF', 'token' => '--color-surface'],
            ['name' => 'Soft Sage Gray', 'role' => 'Border', 'hex' => '#D8E4DD', 'token' => '--color-border'],
            ['name' => 'Charcoal Green', 'role' => 'Text Primary', 'hex' => '#162921', 'token' => '--color-text-primary'],
            ['name' => 'Slate Sage', 'role' => 'Text Muted', 'hex' => '#5A7067', 'token' => '--color-text-muted'],
        ];
    @endphp

    @if ($user->isRole('Owner'))
        <x-alert variant="info" icon="shield">
            Anda masuk sebagai <strong>Owner (Read-Only Monitoring)</strong>. Akses difokuskan pada pemantauan Dashboard,
            Semua Laporan, dan Riwayat Perubahan.
        </x-alert>
    @endif

    <div class="kpi-grid">
        <x-kpi-card
            label="Penjualan Hari Ini"
            value="Rp 0"
            sub="0 transaksi selesai hari ini"
            icon="wallet"
            tone="success"
        />
        <x-kpi-card
            label="Laba Kotor (Bulan Ini)"
            value="Rp 0"
            sub="Ringkasan transaksi selesai"
            icon="chart"
            tone="tint"
        />
        <x-kpi-card
            label="Stok Menipis / Habis"
            value="0 Barang"
            sub="Pantauan batas minimum stok"
            icon="alert"
            tone="warning"
        />
        <x-kpi-card
            label="Batch Near-ED / ED"
            value="0 Batch"
            sub="Batch ED otomatis diblokir di kasir"
            icon="clock"
            tone="danger"
        />
    </div>

    <div class="dash-grid">
        <div class="card">
            <div class="panel-header">
                <div>
                    <div class="panel-title">Panduan Palet Warna &amp; Brand Guideline</div>
                    <div class="panel-sub">Aturan 60-30-10 Apotek Palem Mara &bull; Kontras WCAG AA &ge; 4.5:1</div>
                </div>
                <x-badge variant="success">Design System Aktif</x-badge>
            </div>
            <div class="table-wrap">
                <table class="table-apm">
                    <thead>
                        <tr>
                            <th>Swatch</th>
                            <th>Peran</th>
                            <th>Nama Warna</th>
                            <th>Kode HEX</th>
                            <th>Token CSS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($brandSwatches as $swatch)
                            <tr>
                                <td>
                                    <span
                                        class="inline-block w-6 h-6 rounded-md border border-pharmacy-border align-middle"
                                        style="background-color: {{ $swatch['hex'] }};"
                                    ></span>
                                </td>
                                <td class="font-semibold text-pharmacy-text">{{ $swatch['role'] }}</td>
                                <td>{{ $swatch['name'] }}</td>
                                <td class="mono font-bold text-pharmacy-primary-ink">{{ $swatch['hex'] }}</td>
                                <td class="mono text-[0.76rem] text-pharmacy-muted">{{ $swatch['token'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            <div class="card">
                <div class="panel-header">
                    <div>
                        <div class="panel-title">Status Semantik Operasional</div>
                        <div class="panel-sub">Badge status standar untuk stok, transaksi, dan ED</div>
                    </div>
                </div>
                <div class="panel-body flex flex-col gap-3">
                    <div class="flex flex-wrap gap-2">
                        <x-badge variant="success">Stok Aman / Lunas</x-badge>
                        <x-badge variant="warning">Stok Menipis / Near-ED</x-badge>
                        <x-badge variant="danger">Stok Habis / Kedaluwarsa</x-badge>
                        <x-badge variant="info">Resep Dokter / Catatan</x-badge>
                        <x-badge variant="secondary">Bebas / Kategori</x-badge>
                        <x-badge variant="muted">Nonaktif / Arsip</x-badge>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" class="btn btn-primary btn-sm">
                            <x-icon name="check" :size="15" />
                            Aksi Utama (10%)
                        </button>
                        <button type="button" class="btn btn-tint btn-sm">Aksi Tint</button>
                        <button type="button" class="btn btn-secondary btn-sm">Sekunder</button>
                        <button type="button" class="btn btn-outline btn-sm">Outline</button>
                        <button type="button" class="btn btn-danger btn-sm">Hapus / Batal</button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="panel-header">
                    <div>
                        <div class="panel-title">Sesi &amp; Peran Aktif</div>
                        <div class="panel-sub">Tata letak sidebar otomatis menyesuaikan hak akses peran</div>
                    </div>
                </div>
                <div class="panel-body flex flex-col gap-2 text-[0.83rem]">
                    <div class="flex justify-between py-1 border-b border-pharmacy-border">
                        <span class="text-pharmacy-muted">Petugas</span>
                        <span class="font-bold text-pharmacy-text">{{ $user->name }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-pharmacy-border">
                        <span class="text-pharmacy-muted">Username</span>
                        <span class="mono font-semibold text-pharmacy-text">{{ $user->username }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-pharmacy-border">
                        <span class="text-pharmacy-muted">Peran</span>
                        <x-badge variant="secondary">{{ $user->role }}</x-badge>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-pharmacy-muted">Tipografi Utama</span>
                        <span class="font-semibold text-pharmacy-text">Segoe UI / System UI (Offline)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
