
@extends('layouts.app')

@section('title', 'Data Obat')
@section('page_title', 'Data Obat & Master')
@section('page_subtitle', 'Kelola data obat dan barang apotek.')

@section('content')
    <div class="card">

        {{-- HEADER HALAMAN --}}
        <div class="panel-header">
            <div class="flex items-center gap-3">
                <span
                    class="kpi-icon"
                    style="background: var(--color-tint); color: var(--color-primary-ink); width: 38px; height: 38px;"
                >
                    <x-icon name="pill" :size="19" />
                </span>

                <div>
                    <div class="panel-title">Daftar Barang</div>
                    <div class="panel-sub">
                        Pengelolaan data obat dan barang Apotek Palem Mara.
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <x-badge variant="secondary">
                    Peran: {{ auth()->user()->role }}
                </x-badge>

                <a href="{{ route('barang.create') }}"
                   class="btn btn-primary">
                    + Tambah Barang
                </a>
            </div>
        </div>

        <div class="panel-body">

            {{-- NOTIFIKASI --}}
            @if(session('success'))
                <x-alert variant="success">
                    {{ session('success') }}
                </x-alert>
            @endif

            @if(session('error'))
                <x-alert variant="danger">
                    {{ session('error') }}
                </x-alert>
            @endif

            @if($errors->any())
                <x-alert variant="danger">
                    {{ $errors->first() }}
                </x-alert>
            @endif

            {{-- PENCARIAN DAN FILTER --}}
            <form
                method="GET"
                action="{{ route('barang.index') }}"
                class="flex flex-wrap items-end gap-3 mb-5"
            >

                <div class="form-group flex-1 min-w-[200px]">
                    <label for="search">Cari Barang</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ request('search') }}"
                        class="input-field"
                        placeholder="Kode, nama, atau kandungan..."
                    />
                </div>

                <div class="form-group min-w-[150px]">
                    <label for="jenis_barang">Jenis Barang</label>
                    <select
                        name="jenis_barang"
                        id="jenis_barang"
                        class="input-field"
                    >
                        <option value="">Semua Jenis</option>
                        @foreach($jenisBarang as $jenis)
                            <option value="{{ $jenis }}"
                                @selected(request('jenis_barang') === $jenis)>
                                {{ $jenis }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group min-w-[150px]">
                    <label for="golongan_obat">Golongan Obat</label>
                    <select
                        name="golongan_obat"
                        id="golongan_obat"
                        class="input-field"
                    >
                        <option value="">Semua Golongan</option>
                        @foreach($golonganObat as $golongan)
                            <option value="{{ $golongan }}"
                                @selected(request('golongan_obat') === $golongan)>
                                {{ $golongan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group min-w-[150px]">
                    <label for="id_kategori">Kategori</label>
                    <select
                        name="id_kategori"
                        id="id_kategori"
                        class="input-field"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach($kategoris as $kategori)
                            <option
                                value="{{ $kategori->id_kategori }}"
                                @selected((string) request('id_kategori') === (string) $kategori->id_kategori)
                            >
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group min-w-[150px]">
                    <label for="id_supplier">Supplier</label>
                    <select
                        name="id_supplier"
                        id="id_supplier"
                        class="input-field"
                    >
                        <option value="">Semua Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option
                                value="{{ $supplier->id_supplier }}"
                                @selected((string) request('id_supplier') === (string) $supplier->id_supplier)
                            >
                                {{ $supplier->nama_supplier }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="search" :size="16" />
                        Filter
                    </button>

                    <a href="{{ route('barang.index') }}" class="btn">
                        Reset
                    </a>
                </div>
            </form>

            {{-- INFORMASI DAFTAR --}}
            <div class="flex items-center justify-between mb-3">
                <div class="font-bold text-pharmacy-text">
                    Data Barang
                </div>

                <div class="text-sm text-pharmacy-muted">
                    Total: {{ $barangs->total() }} barang
                </div>
            </div>

            {{-- TABEL BARANG --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="text-left p-3">Kode</th>
                            <th class="text-left p-3">Nama Barang</th>
                            <th class="text-left p-3">Jenis</th>
                            <th class="text-left p-3">Golongan</th>
                            <th class="text-left p-3">Kategori</th>
                            <th class="text-left p-3">Supplier</th>
                            <th class="text-left p-3">Status</th>
                            <th class="text-left p-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($barangs as $barang)
                            <tr>
                                <td class="p-3">
                                    {{ $barang->kode_barang }}
                                </td>

                                <td class="p-3 font-semibold">
                                    {{ $barang->nama_barang }}
                                </td>

                                <td class="p-3">
                                    {{ $barang->jenis_barang }}
                                </td>

                                <td class="p-3">
                                    {{ $barang->golongan_obat }}
                                </td>

                                <td class="p-3">
                                    {{ $barang->kategori?->nama_kategori ?? '-' }}
                                </td>

                                <td class="p-3">
                                    {{ $barang->supplier?->nama_supplier ?? '-' }}
                                </td>

                                <td class="p-3">
                                    @if($barang->status === 'Aktif')
                                        <x-badge variant="success">
                                            Aktif
                                        </x-badge>
                                    @else
                                        <x-badge variant="secondary">
                                            Nonaktif
                                        </x-badge>
                                    @endif
                                </td>

                                <td class="p-3">
                                    <div class="flex items-center gap-2">

                                        <a
                                            href="{{ route('barang.edit', $barang) }}"
                                            class="btn"
                                        >
                                            Edit
                                        </a>

                                        @if($barang->status === 'Aktif')
                                            <form
                                                method="POST"
                                                action="{{ route('barang.destroy', $barang) }}"
                                                onsubmit="return confirm('Yakin ingin menonaktifkan barang ini?')"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="btn"
                                                    style="color: #dc2626;"
                                                >
                                                    Nonaktifkan
                                                </button>
                                            </form>
                                        @endif

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="8" class="p-6 text-center">
                                    <div class="empty-state">
                                        <x-icon
                                            name="package-search"
                                            :size="28"
                                        />

                                        <div class="font-bold">
                                            Belum Ada Data Barang
                                        </div>

                                        <p class="text-pharmacy-muted">
                                            Silakan tambahkan data obat atau barang apotek.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            <div class="mt-4">
                {{ $barangs->withQueryString()->links() }}
            </div>

        </div>
    </div>
@endsection
