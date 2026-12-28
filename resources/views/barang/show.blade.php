@extends('layouts.app')

@section('title', $barang->nama_barang.' — Data Obat')
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        $rp = static function (float|int $amount): string {
            $rounded = (int) round($amount);

            return ($rounded < 0 ? '-Rp ' : 'Rp ').number_format(abs($rounded), 0, ',', '.');
        };

        $validStok = $barang->activeStock();
        $expStok = $barang->expiredStock();
        $avail = $barang->availabilityMeta();
        $satJual = $barang->satuanJual?->nama_satuan ?? 'Satuan';
        $satBeli = $barang->satuanBeli?->nama_satuan ?? 'Kemasan';
        $isKonsinyasi = $barang->jenis_barang === 'Konsinyasi';
        $fotoSrc = $barang->resolvedFotoUrl();
        $jenisVariant = match ($barang->jenis_barang) {
            'Konsinyasi' => 'info',
            'Prekursor' => 'warning',
            default => 'secondary',
        };
        $bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <a href="{{ route('barang.index') }}" class="btn btn-outline btn-sm">
            <x-icon name="back" :size="14" />
            <span>Kembali ke Katalog Obat</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($canCrudBarang)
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

    @if ($errors->any())
        <x-alert variant="danger" icon="alert">
            {{ $errors->first() }}
        </x-alert>
    @endif

    <div class="card p-[1.15rem]">
        <div class="detail-hero">
            {{-- Panel Foto Obat --}}
            <div class="photo-box">
                <div class="photo-preview">
                    @if ($fotoSrc)
                        <img src="{{ $fotoSrc }}" alt="{{ $barang->nama_barang }}" width="270" height="220" />
                    @else
                        <div class="flex flex-col items-center gap-[0.35rem]" style="color: var(--color-primary-ink);">
                            <div
                                class="flex items-center justify-center rounded-xl border"
                                style="width: 52px; height: 52px; background: rgba(255,255,255,0.85); border-color: var(--color-border);"
                            >
                                <x-icon :name="$barang->placeholderIconName()" :size="26" />
                            </div>
                            <div class="text-[0.74rem] font-bold uppercase tracking-[0.03em]">
                                {{ $barang->bentuk_sediaan ?: 'Obat' }}
                            </div>
                            <div class="text-[0.7rem] text-pharmacy-muted">Belum ada foto</div>
                        </div>
                    @endif
                </div>

                @if ($canCrudBarang)
                    <div class="photo-actions">
                        <form
                            id="drugPhotoForm"
                            method="POST"
                            action="{{ route('barang.foto.upload', $barang) }}"
                            enctype="multipart/form-data"
                        >
                            @csrf
                            <label for="drugPhotoUpload" class="btn btn-primary btn-sm w-full">
                                <x-icon name="camera" :size="15" />
                                <span>{{ $fotoSrc ? 'Ganti Foto Obat' : 'Tambah Foto Obat' }}</span>
                                <input
                                    type="file"
                                    id="drugPhotoUpload"
                                    name="foto"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="hidden"
                                    onchange="if (this.files && this.files.length) this.form.submit();"
                                />
                            </label>
                        </form>

                        @if ($fotoSrc)
                            <form
                                method="POST"
                                action="{{ route('barang.foto.delete', $barang) }}"
                                onsubmit="return confirm('Hapus foto untuk {{ addslashes($barang->nama_barang) }} dari katalog?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline btn-xs w-full" style="color: var(--color-danger);">
                                    Hapus Foto
                                </button>
                            </form>
                        @endif

                        <span class="form-hint text-center">Format JPG, PNG, atau WebP (maks. 2 MB).</span>
                    </div>
                @endif
            </div>

            {{-- Panel Utama Informasi & 3 Sub-tab --}}
            <div class="flex flex-col gap-[0.9rem] min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-2.5">
                    <div>
                        <div class="flex flex-wrap gap-1.5 mb-1.5">
                            <x-badge :variant="$jenisVariant">{{ $barang->jenis_barang }}</x-badge>
                            <x-badge :variant="$barang->golongan_obat === 'Keras' ? 'danger' : 'muted'">
                                Gol. {{ $barang->golongan_obat }}
                            </x-badge>
                            <x-badge :variant="$avail['variant']">
                                {{ $avail['label'] }} ({{ $validStok }} {{ $satJual }})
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
                            {{ $rp((float) $barang->harga_jual) }}
                            <span class="text-[0.78rem] font-semibold text-pharmacy-muted">/ {{ $satJual }}</span>
                        </div>
                    </div>
                </div>

                {{-- 3 Sub-tab Detail Obat sesuai v3 --}}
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

                {{-- Isi Tab --}}
                @if ($activeDetailTab === 'ringkasan')
                    <div class="flex flex-col gap-4">
                        <div
                            class="grid-3 rounded-lg border p-[0.9rem] text-[0.83rem]"
                            style="background: var(--color-bg); border-color: var(--color-border);"
                        >
                            <div>
                                <span class="text-pharmacy-muted">Kandungan Aktif:</span><br />
                                <strong>{{ $barang->kandungan }}</strong>
                            </div>
                            <div>
                                <span class="text-pharmacy-muted">Sediaan &amp; Kemasan:</span><br />
                                <strong>{{ $barang->bentuk_sediaan }} (1 {{ $satBeli }} = {{ $barang->isi_per_kemasan }} {{ $satJual }})</strong>
                            </div>
                            <div>
                                <span class="text-pharmacy-muted">Supplier Utama:</span><br />
                                <strong>{{ $barang->supplier?->nama_supplier ?? '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-pharmacy-muted">Kategori Margin:</span><br />
                                <strong>
                                    {{ $barang->kategori?->nama_kategori ?? '-' }}
                                    @if ($isKonsinyasi)
                                        (Input Manual)
                                    @elseif ($barang->kategori)
                                        ({{ $barang->kategori->formattedMarginMin() }}–{{ $barang->kategori->formattedMarginMax() }})
                                    @endif
                                </strong>
                            </div>
                            <div>
                                <span class="text-pharmacy-muted">Harga Beli / Modal:</span><br />
                                <strong class="mono">{{ $rp((float) $barang->harga_beli) }} / {{ $satJual }}</strong>
                            </div>
                            <div>
                                <span class="text-pharmacy-muted">Harga Jual Saat Ini:</span><br />
                                <strong class="mono text-[0.98rem]" style="color: var(--color-primary-ink);">
                                    {{ $rp((float) $barang->harga_jual) }} / {{ $satJual }}
                                </strong>
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div class="font-extrabold text-[0.88rem] text-pharmacy-text">Stok per Batch &amp; Kedaluwarsa</div>
                                <a
                                    href="{{ route('stok.index', ['tab' => 'kartu', 'barang' => $barang->id_barang]) }}"
                                    class="btn btn-outline btn-xs"
                                >
                                    <x-icon name="layers" :size="13" />
                                    <span>Lihat Kartu Stok</span>
                                </a>
                            </div>

                            <div class="table-wrap rounded-lg border" style="border-color: var(--color-border);">
                                <table class="table-apm">
                                    <thead>
                                        <tr>
                                            <th>No. Batch</th>
                                            <th>Kedaluwarsa</th>
                                            <th class="text-right">Stok</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($barang->batchBarang as $batch)
                                            @php
                                                $edDate = $batch->tanggal_kadaluarsa;
                                                $edLabel = $edDate ? $bulanSingkat[$edDate->month - 1].' '.$edDate->year : '-';
                                                $isEd = $batch->isExpired() || $batch->status_karantina;
                                                $isNearEd = ! $isEd && $batch->stok > 0 && $edDate && $edDate->copy()->endOfMonth()->lte($nearEdThreshold);
                                            @endphp
                                            <tr>
                                                <td class="mono"><strong>{{ $batch->nomor_batch }}</strong></td>
                                                <td>{{ $edLabel }}</td>
                                                <td class="text-right mono">{{ $batch->stok }} {{ $satJual }}</td>
                                                <td>
                                                    @if ($isEd)
                                                        <x-badge variant="danger">Kedaluwarsa</x-badge>
                                                    @elseif ($isNearEd)
                                                        <x-badge variant="warning">Near-ED</x-badge>
                                                    @elseif ($batch->stok <= 0)
                                                        <x-badge variant="muted">Habis</x-badge>
                                                    @else
                                                        <x-badge variant="success">Layak Jual</x-badge>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-pharmacy-muted py-5">
                                                    Belum ada stok batch. Catat melalui Barang Masuk.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <x-harga.riwayat :barang="$barang" />
                    </div>
                @elseif ($activeDetailTab === 'harga')
                    <div class="flex flex-col gap-4" id="panelUpdateHarga">
                        <div class="rounded-xl border" style="border-color: var(--color-border); background: var(--color-surface);">
                            <div class="panel-header">
                                <div>
                                    <div class="panel-title">Update Harga</div>
                                    <div class="panel-sub">
                                        @if ($isKonsinyasi)
                                            Mode Input Manual Konsinyasi — harga beli/setor dan harga jual diisi langsung tanpa rumus diskon, PPN, atau margin.
                                        @else
                                            Kalkulator Harga Beli (Diskon &amp; PPN) dan Penetapan Margin Kategori untuk {{ $barang->nama_barang }}.
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-[0.78rem]">
                                    <div class="rounded-lg border px-3 py-1.5" style="background: var(--color-bg); border-color: var(--color-border);">
                                        <span class="text-pharmacy-muted">Harga Beli Aktif:</span>
                                        <strong class="mono ml-1 text-pharmacy-text">{{ $rp((float) $barang->harga_beli) }}</strong>
                                    </div>
                                    <div class="rounded-lg border px-3 py-1.5" style="background: var(--color-tint); border-color: rgba(15, 138, 67, 0.22);">
                                        <span class="text-pharmacy-primary-ink">Harga Jual Aktif:</span>
                                        <strong class="mono ml-1 text-pharmacy-primary-ink">{{ $rp((float) $barang->harga_jual) }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="panel-body">
                                <x-harga.kalkulator :barang="$barang" :prefill="$prefill" />
                            </div>
                        </div>

                        <x-harga.riwayat :barang="$barang" />
                    </div>
                @elseif ($activeDetailTab === 'edit')
                    <form
                        method="POST"
                        action="{{ route('barang.update', $barang) }}"
                        class="flex flex-col gap-3.5"
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_redirect" value="show" />

                        <div class="grid-2">
                            <div class="form-group">
                                <label for="epCode">Kode Barang</label>
                                <input
                                    id="epCode"
                                    name="kode_barang"
                                    class="input-field mono"
                                    value="{{ old('kode_barang', $barang->kode_barang) }}"
                                    readonly
                                    style="background: var(--color-bg);"
                                />
                            </div>
                            <div class="form-group">
                                <label for="epName">Nama Obat / Barang</label>
                                <input
                                    id="epName"
                                    name="nama_barang"
                                    class="input-field"
                                    value="{{ old('nama_barang', $barang->nama_barang) }}"
                                    required
                                />
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label for="epIng">Kandungan &amp; Kekuatan</label>
                                <input
                                    id="epIng"
                                    name="kandungan"
                                    class="input-field"
                                    value="{{ old('kandungan', $barang->kandungan) }}"
                                    required
                                />
                            </div>
                            <div class="form-group">
                                <label for="epForm">Bentuk Sediaan</label>
                                <input
                                    id="epForm"
                                    name="bentuk_sediaan"
                                    class="input-field"
                                    value="{{ old('bentuk_sediaan', $barang->bentuk_sediaan) }}"
                                    required
                                />
                            </div>
                        </div>

                        <div class="grid-3">
                            <div class="form-group">
                                <label for="epJenis">Jenis Barang</label>
                                <select id="epJenis" name="jenis_barang" class="select-field" required>
                                    @foreach ($jenisBarang as $jenis)
                                        <option value="{{ $jenis }}" @selected(old('jenis_barang', $barang->jenis_barang) === $jenis)>
                                            {{ $jenis }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="epGol">Golongan Obat</label>
                                <select id="epGol" name="golongan_obat" class="select-field" required>
                                    @foreach ($golonganObat as $golongan)
                                        <option value="{{ $golongan }}" @selected(old('golongan_obat', $barang->golongan_obat) === $golongan)>
                                            {{ $golongan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="epCat">Kategori Margin</label>
                                <select id="epCat" name="id_kategori" class="select-field" required>
                                    @foreach ($kategoris as $kategori)
                                        <option
                                            value="{{ $kategori->id_kategori }}"
                                            @selected((string) old('id_kategori', $barang->id_kategori) === (string) $kategori->id_kategori)
                                        >
                                            {{ $kategori->nama_kategori }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid-4">
                            <div class="form-group">
                                <label for="epSup">Supplier Utama</label>
                                <select id="epSup" name="id_supplier" class="select-field" required>
                                    @foreach ($suppliers as $supplier)
                                        <option
                                            value="{{ $supplier->id_supplier }}"
                                            @selected((string) old('id_supplier', $barang->id_supplier) === (string) $supplier->id_supplier)
                                        >
                                            {{ $supplier->nama_supplier }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="epSatB">Satuan Beli</label>
                                <select id="epSatB" name="id_satuan_beli" class="select-field" required>
                                    @foreach ($satuans as $satuan)
                                        <option
                                            value="{{ $satuan->id_satuan }}"
                                            @selected((string) old('id_satuan_beli', $barang->id_satuan_beli) === (string) $satuan->id_satuan)
                                        >
                                            {{ $satuan->nama_satuan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="epSatJ">Satuan Jual</label>
                                <select id="epSatJ" name="id_satuan_jual" class="select-field" required>
                                    @foreach ($satuans as $satuan)
                                        <option
                                            value="{{ $satuan->id_satuan }}"
                                            @selected((string) old('id_satuan_jual', $barang->id_satuan_jual) === (string) $satuan->id_satuan)
                                        >
                                            {{ $satuan->nama_satuan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="epIsi">Isi / Kemasan (&gt;0)</label>
                                <input
                                    type="number"
                                    id="epIsi"
                                    name="isi_per_kemasan"
                                    class="input-field mono"
                                    min="1"
                                    value="{{ old('isi_per_kemasan', $barang->isi_per_kemasan) }}"
                                    required
                                />
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label for="epMin">Stok Minimum Peringatan ({{ $satJual }})</label>
                                <input
                                    type="number"
                                    id="epMin"
                                    name="stok_minimum"
                                    class="input-field mono"
                                    min="0"
                                    value="{{ old('stok_minimum', $barang->stok_minimum) }}"
                                    required
                                />
                            </div>
                            <div class="form-group">
                                <label>Pengaturan Harga</label>
                                <a
                                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}"
                                    class="btn btn-tint"
                                >
                                    <x-icon :name="$isKonsinyasi ? 'handshake' : 'calc'" :size="15" />
                                    <span>Buka Tab Update Harga &amp; Kalkulator</span>
                                </a>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t" style="border-color: var(--color-border);">
                            <button type="submit" class="btn btn-primary">
                                Simpan Perubahan Data Obat
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
