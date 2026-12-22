@extends('layouts.app')

@php
    $isEdit = isset($barang);
    $konsinyasiCat = $kategoris->first(fn ($cat) => stripos($cat->nama_kategori, 'konsinyasi') !== false);
    $selectedJenis = old('jenis_barang', $barang->jenis_barang ?? 'Obat Biasa');
@endphp

@section('title', $isEdit ? 'Edit Data Obat' : 'Tambah Obat Baru')
@section('page_title', $isEdit ? 'Edit Data Obat' : 'Tambah Obat Baru')
@section('page_subtitle', 'Lengkapi identitas obat, satuan kemasan, harga, dan foto katalog.')

@section('content')
    <div class="flex items-center justify-between gap-2">
        <a
            href="{{ $isEdit ? route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) : route('barang.index') }}"
            class="btn btn-outline btn-sm"
        >
            <x-icon name="back" :size="14" />
            <span>{{ $isEdit ? 'Kembali ke Detail Obat' : 'Kembali ke Katalog Obat' }}</span>
        </a>
    </div>

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">{{ $isEdit ? 'Ubah Informasi Obat: '.$barang->nama_barang : 'Tambah Obat Baru' }}</div>
                <div class="panel-sub">Barang ganda dengan nama dan kandungan yang sama akan ditolak otomatis.</div>
            </div>
        </div>

        <div class="panel-body">
            @if ($errors->any())
                <div class="mb-4">
                    <x-alert variant="danger" icon="alert">
                        <div>
                            <strong>Periksa kembali data berikut:</strong>
                            <ul class="mt-1 list-disc pl-5 text-[0.8rem]">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </x-alert>
                </div>
            @endif

            <form
                method="POST"
                action="{{ $isEdit ? route('barang.update', $barang) : route('barang.store') }}"
                enctype="multipart/form-data"
                class="flex flex-col gap-3.5"
            >
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @else
                    <input type="hidden" name="_redirect" value="show" />
                @endif

                <div class="grid-2">
                    <div class="form-group">
                        <label for="npCode">Kode Barang</label>
                        <input
                            type="text"
                            id="npCode"
                            name="kode_barang"
                            class="input-field mono"
                            value="{{ old('kode_barang', $barang->kode_barang ?? ($suggestedKode ?? '')) }}"
                            placeholder="Contoh: OBT-008"
                            maxlength="30"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="npName">Nama Obat / Barang</label>
                        <input
                            type="text"
                            id="npName"
                            name="nama_barang"
                            class="input-field"
                            value="{{ old('nama_barang', $barang->nama_barang ?? '') }}"
                            placeholder="Misal: Ibuprofen 400mg"
                            maxlength="150"
                            required
                        />
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="npIng">Kandungan &amp; Kekuatan</label>
                        <input
                            type="text"
                            id="npIng"
                            name="kandungan"
                            class="input-field"
                            value="{{ old('kandungan', $barang->kandungan ?? '') }}"
                            placeholder="Misal: Ibuprofen 400mg"
                            maxlength="200"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="npForm">Bentuk Sediaan</label>
                        <input
                            type="text"
                            id="npForm"
                            name="bentuk_sediaan"
                            class="input-field"
                            value="{{ old('bentuk_sediaan', $barang->bentuk_sediaan ?? 'Tablet') }}"
                            placeholder="Tablet / Sirup / Salep / Alat"
                            maxlength="60"
                            required
                        />
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label for="npJenis">Jenis Barang</label>
                        <select
                            id="npJenis"
                            name="jenis_barang"
                            class="select-field"
                            data-konsinyasi-cat-id="{{ $konsinyasiCat?->id_kategori ?? '' }}"
                            required
                        >
                            @foreach ($jenisBarang as $jenis)
                                <option value="{{ $jenis }}" @selected($selectedJenis === $jenis)>
                                    {{ $jenis }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="npGol">Golongan Obat</label>
                        <select id="npGol" name="golongan_obat" class="select-field" required>
                            @foreach ($golonganObat as $golongan)
                                <option value="{{ $golongan }}" @selected(old('golongan_obat', $barang->golongan_obat ?? 'Bebas') === $golongan)>
                                    {{ $golongan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="npCat">Kategori Margin</label>
                        <select id="npCat" name="id_kategori" class="select-field" required>
                            <option value="">Pilih Kategori</option>
                            @foreach ($kategoris as $kategori)
                                <option
                                    value="{{ $kategori->id_kategori }}"
                                    @selected((string) old('id_kategori', $barang->id_kategori ?? '') === (string) $kategori->id_kategori)
                                >
                                    {{ $kategori->nama_kategori }} ({{ $kategori->formattedMarginMin() }}–{{ $kategori->formattedMarginMax() }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="npKnsHint" style="{{ $selectedJenis === 'Konsinyasi' ? '' : 'display: none;' }}">
                    <x-alert variant="info" icon="handshake">
                        <strong>Konsinyasi:</strong> Harga beli/setor dan harga jual langsung diinput manual sesuai kesepakatan penitip.
                    </x-alert>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label for="npSup">Supplier Utama</label>
                        <select id="npSup" name="id_supplier" class="select-field" required>
                            <option value="">Pilih Supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option
                                    value="{{ $supplier->id_supplier }}"
                                    @selected((string) old('id_supplier', $barang->id_supplier ?? '') === (string) $supplier->id_supplier)
                                >
                                    {{ $supplier->nama_supplier }} ({{ $supplier->jenis_supplier }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="npSatB">Satuan Beli</label>
                        <select id="npSatB" name="id_satuan_beli" class="select-field" required>
                            <option value="">Pilih Satuan Beli</option>
                            @foreach ($satuans as $satuan)
                                <option
                                    value="{{ $satuan->id_satuan }}"
                                    @selected((string) old('id_satuan_beli', $barang->id_satuan_beli ?? '') === (string) $satuan->id_satuan)
                                >
                                    {{ $satuan->nama_satuan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="npSatJ">Satuan Jual</label>
                        <select id="npSatJ" name="id_satuan_jual" class="select-field" required>
                            <option value="">Pilih Satuan Jual</option>
                            @foreach ($satuans as $satuan)
                                <option
                                    value="{{ $satuan->id_satuan }}"
                                    @selected((string) old('id_satuan_jual', $barang->id_satuan_jual ?? '') === (string) $satuan->id_satuan)
                                >
                                    {{ $satuan->nama_satuan }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid-4">
                    <div class="form-group">
                        <label for="npIsi">Isi / Kemasan</label>
                        <input
                            type="number"
                            id="npIsi"
                            name="isi_per_kemasan"
                            class="input-field mono"
                            min="1"
                            value="{{ old('isi_per_kemasan', $barang->isi_per_kemasan ?? 1) }}"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="npBeli">Harga Beli (Rp)</label>
                        <input
                            type="number"
                            id="npBeli"
                            name="harga_beli"
                            class="input-field mono"
                            min="0"
                            step="1"
                            value="{{ old('harga_beli', isset($barang) ? (int) round((float) $barang->harga_beli) : 0) }}"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="npJual">Harga Jual (Rp)</label>
                        <input
                            type="number"
                            id="npJual"
                            name="harga_jual"
                            class="input-field mono"
                            min="0"
                            step="1"
                            value="{{ old('harga_jual', isset($barang) ? (int) round((float) $barang->harga_jual) : 0) }}"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="npMin">Stok Minimum</label>
                        <input
                            type="number"
                            id="npMin"
                            name="stok_minimum"
                            class="input-field mono"
                            min="0"
                            value="{{ old('stok_minimum', $barang->stok_minimum ?? 5) }}"
                            required
                        />
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="npPhoto">Foto Obat (Opsional)</label>
                        <input
                            type="file"
                            id="npPhoto"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            class="input-field input-sm"
                        />
                        <span class="form-hint">Format JPG, PNG, atau WebP, ukuran maksimal 2 MB.</span>
                    </div>

                    <div class="form-group">
                        <label for="npStatus">Status Obat</label>
                        <select id="npStatus" name="status" class="select-field" required>
                            <option value="Aktif" @selected(old('status', $barang->status ?? 'Aktif') === 'Aktif')>Aktif</option>
                            <option value="Nonaktif" @selected(old('status', $barang->status ?? 'Aktif') === 'Nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t" style="border-color: var(--color-border);">
                    <a
                        href="{{ $isEdit ? route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) : route('barang.index') }}"
                        class="btn btn-outline btn-sm"
                    >
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan & Buka Card' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const jenisSel = document.getElementById('npJenis');
            const catSel = document.getElementById('npCat');
            const hintBox = document.getElementById('npKnsHint');

            if (!jenisSel || !hintBox) {
                return;
            }

            const syncKonsinyasi = () => {
                const isKns = jenisSel.value === 'Konsinyasi';
                hintBox.style.display = isKns ? 'block' : 'none';
                const knsCatId = jenisSel.getAttribute('data-konsinyasi-cat-id');
                if (isKns && catSel && knsCatId) {
                    catSel.value = knsCatId;
                }
            };

            jenisSel.addEventListener('change', syncKonsinyasi);
        });
    </script>
@endpush
