@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        $rp = static function (float|int $amount): string {
            $rounded = (int) round($amount);

            return ($rounded < 0 ? '-Rp ' : 'Rp ').number_format(abs($rounded), 0, ',', '.');
        };
    @endphp

    <div class="flex flex-col gap-4">
        {{-- Baris Navigasi & Switcher Obat --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}"
                    class="btn btn-tint btn-sm inline-flex items-center gap-1.5"
                >
                    <x-icon name="pill" :size="14" />
                    Buka Panel Update Harga di Detail Obat
                </a>
                <a
                    href="{{ route('barang.index') }}"
                    class="btn btn-outline btn-sm inline-flex items-center gap-1.5 rounded-lg border border-[#D8E4DD] bg-white px-3 py-1.5 text-[0.78rem] font-semibold text-[#162921] hover:bg-[#F6FAF7]"
                >
                    <x-icon name="back" :size="14" />
                    Kembali ke Data Obat
                </a>
            </div>

            <div class="flex items-center gap-2">
                <label for="hargaProductSwitcher" class="text-[0.78rem] font-bold text-[#5A7067]">
                    Pilih Obat:
                </label>
                <select
                    id="hargaProductSwitcher"
                    class="select-field input-sm rounded-lg border border-[#D8E4DD] bg-white px-3 py-1.5 text-[0.82rem] text-[#162921]"
                    data-product-switcher
                >
                    @foreach ($allProducts as $item)
                        <option
                            value="{{ route('barang.harga.show', $item) }}"
                            @selected($item->id_barang === $barang->id_barang)
                        >
                            {{ $item->kode_barang }} — {{ $item->nama_barang }} ({{ $item->jenis_barang }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Ringkasan Identitas Obat & Harga Aktif --}}
        <div class="card rounded-xl border border-[#D8E4DD] bg-white p-4">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#D8E4DD] pb-4 mb-4">
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-badge :variant="$barang->jenis_barang === 'Konsinyasi' ? 'info' : ($barang->jenis_barang === 'Prekursor' ? 'warning' : 'secondary')">
                            {{ $barang->jenis_barang }}
                        </x-badge>
                        <x-badge :variant="$barang->golongan_obat === 'Keras' ? 'danger' : 'muted'">
                            Gol. {{ $barang->golongan_obat }}
                        </x-badge>
                        <x-badge variant="muted">
                            1 {{ $barang->satuanBeli?->nama_satuan ?? 'Kemasan' }} = {{ $barang->isi_per_kemasan }} {{ $barang->satuanJual?->nama_satuan ?? 'Satuan' }}
                        </x-badge>
                    </div>

                    <h2 class="text-[1.2rem] font-extrabold text-[#162921]">
                        {{ $barang->nama_barang }}
                    </h2>
                    <div class="text-[0.8rem] text-[#5A7067]">
                        {{ $barang->kode_barang }} &bull; {{ $barang->kandungan }} &bull; Kategori:
                        <strong>{{ $barang->kategori?->nama_kategori ?? '-' }}</strong>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-6">
                    <div class="text-right">
                        <div class="text-[0.72rem] text-[#5A7067]">Harga Beli Aktif</div>
                        <div class="mono text-[1.05rem] font-bold text-[#162921]">
                            {{ $rp((float) $barang->harga_beli) }}
                            <span class="text-[0.74rem] font-medium text-[#5A7067]">/ {{ $barang->satuanJual?->nama_satuan ?? 'Satuan' }}</span>
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="text-[0.72rem] text-[#5A7067]">Harga Jual Aktif</div>
                        <div class="mono text-[1.25rem] font-extrabold text-[#0B6B34]">
                            {{ $rp((float) $barang->harga_jual) }}
                            <span class="text-[0.76rem] font-semibold text-[#5A7067]">/ {{ $barang->satuanJual?->nama_satuan ?? 'Satuan' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Komponen Kalkulator Harga Reusable --}}
            <x-harga.kalkulator :barang="$barang" :prefill="$prefill" />
        </div>

        {{-- Komponen Catatan Perubahan Harga Reusable --}}
        <x-harga.riwayat :barang="$barang" />
    </div>
@endsection
