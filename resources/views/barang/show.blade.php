@extends('layouts.app')

@section('title', $barang->nama_barang.' — Data Obat')
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag;

        if (! isset($drugSummary) || ! isset($batchRows)) {
            $fallbackPayload = app(\App\Services\Barang\BarangDetailService::class)->buildDetailPayload(
                barang: $barang,
                viewer: auth()->user(),
                requestedTab: $activeDetailTab ?? 'ringkasan',
                queryParams: $prefill ?? [],
                loadFromDatabase: false,
            );
            $drugSummary = $drugSummary ?? $fallbackPayload['drugSummary'];
            $batchRows = $batchRows ?? $fallbackPayload['batchRows'];
        }

        $avail = $drugSummary['availability'];
        $satJual = $drugSummary['satuan_jual'];
        $isKonsinyasi = $drugSummary['is_konsinyasi'];
        $fotoSrc = $drugSummary['foto_url'];
        $placeholderIcon = $drugSummary['placeholder_icon'];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <a href="{{ route('barang.index') }}" class="btn btn-outline btn-sm">
            <x-icon name="back" :size="14" />
            <span>Kembali ke Katalog Obat</span>
        </a>

        {{-- Tombol Aksi Cepat Halaman Detail Obat (APM-320: Edit, Update Harga, Ganti Foto, Status) --}}
        <div class="flex flex-wrap items-center gap-2">
            @if ($canCrudBarang)
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-trigger-photo-upload="drugPhotoUpload"
                >
                    <x-icon name="camera" :size="14" />
                    <span>{{ $fotoSrc ? 'Ganti Foto' : 'Tambah Foto' }}</span>
                </button>
            @endif

            @if ($canEditPrice)
                <a
                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}"
                    class="btn btn-tint btn-sm"
                >
                    <x-icon :name="$isKonsinyasi ? 'handshake' : 'calc'" :size="14" />
                    <span>Update Harga</span>
                </a>
            @endif

            @if ($canCrudBarang)
                <a
                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'edit']) }}"
                    class="btn btn-outline btn-sm"
                >
                    <x-icon name="edit" :size="14" />
                    <span>Edit Obat</span>
                </a>

                <form method="POST" action="{{ route('barang.toggle-status', $barang) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline btn-sm">
                        {{ $barang->status === 'Aktif' ? 'Nonaktifkan Obat' : 'Aktifkan Obat' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if ($viewErrors->any())
        <x-alert variant="danger" icon="alert">
            {{ $viewErrors->first() }}
        </x-alert>
    @endif

    <div class="card p-[1.15rem]">
        <div class="detail-hero">
            {{-- Panel Foto Lokal Obat --}}
            @include('barang.partials.detail-photo-panel', [
                'barang' => $barang,
                'fotoSrc' => $fotoSrc,
                'placeholderIcon' => $placeholderIcon,
                'canCrudBarang' => $canCrudBarang,
            ])

            {{-- Panel Utama Informasi & 3 Sub-tab --}}
            <div class="flex flex-col gap-[0.9rem] min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-2.5">
                    <div>
                        <div class="flex flex-wrap gap-1.5 mb-1.5">
                            <x-badge :variant="$drugSummary['jenis_variant']">{{ $barang->jenis_barang }}</x-badge>
                            <x-badge :variant="$drugSummary['golongan_variant']">
                                Gol. {{ $barang->golongan_obat }}
                            </x-badge>
                            <x-badge :variant="$avail['variant']">
                                {{ $avail['label'] }} ({{ $drugSummary['valid_stock'] }} {{ $satJual }})
                            </x-badge>
                            @if ($barang->status !== 'Aktif')
                                <x-badge variant="muted">Nonaktif</x-badge>
                            @endif
                        </div>

                        <h2 class="text-[1.3rem] font-extrabold leading-[1.2] text-pharmacy-text">
                            {{ $barang->nama_barang }}
                        </h2>
                        <div class="text-[0.82rem] text-pharmacy-muted mt-0.5">
                            <span class="mono">{{ $barang->kode_barang }}</span> &bull; {{ $barang->kandungan }}
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="text-[0.74rem] text-pharmacy-muted">Harga Jual Aktif</div>
                        <div class="mono text-[1.35rem] font-extrabold" style="color: var(--color-primary-ink);">
                            {{ $drugSummary['harga_jual_rp'] }}
                            <span class="text-[0.78rem] font-semibold text-pharmacy-muted">/ {{ $satJual }}</span>
                        </div>
                    </div>
                </div>

                {{-- 3 Sub-tab Detail Obat Terintegrasi --}}
                <div class="sub-tabs" role="tablist" aria-label="Tab detail obat">
                    <a
                        href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
                        role="tab"
                        aria-selected="{{ $activeDetailTab === 'ringkasan' ? 'true' : 'false' }}"
                        class="sub-tab {{ $activeDetailTab === 'ringkasan' ? 'active' : '' }}"
                    >
                        <x-icon name="clipboard" :size="15" />
                        <span>Ringkasan &amp; Batch</span>
                    </a>

                    @if ($canEditPrice)
                        <a
                            href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}"
                            role="tab"
                            aria-selected="{{ $activeDetailTab === 'harga' ? 'true' : 'false' }}"
                            class="sub-tab {{ $activeDetailTab === 'harga' ? 'active' : '' }}"
                        >
                            <x-icon :name="$isKonsinyasi ? 'handshake' : 'calc'" :size="15" />
                            <span>{{ $isKonsinyasi ? 'Update Harga Manual' : 'Update Harga & Kalkulator' }}</span>
                        </a>
                    @endif

                    @if ($canCrudBarang)
                        <a
                            href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'edit']) }}"
                            role="tab"
                            aria-selected="{{ $activeDetailTab === 'edit' ? 'true' : 'false' }}"
                            class="sub-tab {{ $activeDetailTab === 'edit' ? 'active' : '' }}"
                        >
                            <x-icon name="edit" :size="15" />
                            <span>Edit Data Obat</span>
                        </a>
                    @endif
                </div>

                @if ($activeDetailTab === 'ringkasan')
                    @include('barang.partials.detail-tab-ringkasan', [
                        'barang' => $barang,
                        'drugSummary' => $drugSummary,
                        'batchRows' => $batchRows,
                    ])
                @elseif ($activeDetailTab === 'harga')
                    <div class="flex flex-col gap-4">
                        <x-harga.kalkulator :barang="$barang" :prefill="$prefill ?? []" />
                        <x-harga.riwayat :barang="$barang" />
                    </div>
                @elseif ($activeDetailTab === 'edit')
                    @include('barang.partials.detail-tab-edit', [
                        'barang' => $barang,
                        'kategoris' => $kategoris ?? collect(),
                        'suppliers' => $suppliers ?? collect(),
                        'satuans' => $satuans ?? collect(),
                        'jenisBarang' => $jenisBarang ?? \App\Services\Barang\BarangCatalogService::JENIS_OPTIONS,
                        'golonganObat' => $golonganObat ?? \App\Services\Barang\BarangCatalogService::GOLONGAN_OPTIONS,
                        'satJual' => $satJual,
                        'isKonsinyasi' => $isKonsinyasi,
                        'canEditPrice' => $canEditPrice,
                    ])
                @endif
            </div>
        </div>
    </div>
@endsection
