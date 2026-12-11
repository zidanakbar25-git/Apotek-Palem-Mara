
@extends('layouts.app')

@php
    $isEdit = isset($barang);
@endphp

@section('title', $isEdit ? 'Edit Barang' : 'Tambah Barang')
@section('page_title', $isEdit ? 'Edit Barang' : 'Tambah Barang')
@section('page_subtitle', 'Lengkapi informasi barang apotek.')

@section('content')
<div class="card">
    <div class="panel-header">
        <div class="panel-title">Informasi Barang</div>
    </div>

    <div class="panel-body">
        @if($errors->any())
            <div class="mb-4 text-red-600">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
            action="{{ isset($barang) && $barang->exists
                ? route('barang.update', $barang->getKey())
                : route('barang.store') }}">

            @csrf

            @if(isset($barang) && $barang->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @php
                    $fields = [
                        'kode_barang' => 'Kode Barang',
                        'nama_barang' => 'Nama Barang',
                        'kandungan' => 'Kandungan',
                        'bentuk_sediaan' => 'Bentuk Sediaan',
                        'isi_per_kemasan' => 'Isi per Kemasan',
                        'harga_beli' => 'Harga Beli',
                        'harga_jual' => 'Harga Jual',
                        'stok_minimum' => 'Stok Minimum',
                        'foto_url' => 'URL Foto',
                    ];
                @endphp

                @foreach($fields as $field => $label)
                    <div>
                        <label class="block mb-1">{{ $label }}</label>
                        <input
                            type="{{ in_array($field, ['isi_per_kemasan', 'stok_minimum']) ? 'number' : (in_array($field, ['harga_beli', 'harga_jual']) ? 'number' : 'text') }}"
                            name="{{ $field }}"
                            value="{{ old($field, $barang->$field ?? '') }}"
                            @if(in_array($field, ['isi_per_kemasan', 'stok_minimum', 'harga_beli', 'harga_jual']))
                                min="0" step="{{ in_array($field, ['harga_beli', 'harga_jual']) ? '0.01' : '1' }}"
                            @endif
                            class="form-input w-full"
                            @required($field !== 'foto_url')
                        >
                        @error($field)
                            <p class="text-red-600 text-sm">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div>
                    <label class="block mb-1">Jenis Barang</label>
                    <select name="jenis_barang" class="form-input w-full" required>
                        @foreach($jenisBarang as $jenis)
                            <option value="{{ $jenis }}"
                                @selected(old('jenis_barang', $barang->jenis_barang ?? 'Obat Biasa') === $jenis)>
                                {{ $jenis }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1">Golongan Obat</label>
                    <select name="golongan_obat" class="form-input w-full" required>
                        @foreach($golonganObat as $golongan)
                            <option value="{{ $golongan }}"
                                @selected(old('golongan_obat', $barang->golongan_obat ?? 'Bebas') === $golongan)>
                                {{ $golongan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @foreach([
                    'id_kategori' => ['label' => 'Kategori', 'items' => $kategoris, 'key' => 'id_kategori', 'value' => 'nama_kategori'],
                    'id_supplier' => ['label' => 'Supplier', 'items' => $suppliers, 'key' => 'id_supplier', 'value' => 'nama_supplier'],
                    'id_satuan_beli' => ['label' => 'Satuan Beli', 'items' => $satuans, 'key' => 'id_satuan', 'value' => 'nama_satuan'],
                    'id_satuan_jual' => ['label' => 'Satuan Jual', 'items' => $satuans, 'key' => 'id_satuan', 'value' => 'nama_satuan'],
                ] as $field => $config)
                    <div>
                        <label class="block mb-1">{{ $config['label'] }}</label>
                        <select name="{{ $field }}" class="form-input w-full" required>
                            <option value="">Pilih {{ $config['label'] }}</option>
                            @foreach($config['items'] as $item)
                                <option value="{{ $item->{$config['key']} }}"
                                    @selected((string) old($field, $barang->$field ?? '') === (string) $item->{$config['key']})>
                                    {{ $item->{$config['value']} }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach

                <div>
                    <label class="block mb-1">Status</label>
                    <select name="status" class="form-input w-full" required>
                        <option value="Aktif" @selected(old('status', $barang->status ?? 'Aktif') === 'Aktif')>
                            Aktif
                        </option>
                        <option value="Nonaktif" @selected(old('status', $barang->status ?? 'Aktif') === 'Nonaktif')>
                            Nonaktif
                        </option>
                    </select>
                </div>
            </div>

            <div class="flex gap-3 mt-6">
                <button type="submit" class="btn btn-primary">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
                </button>

                <a href="{{ route('barang.index') }}" class="btn">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection