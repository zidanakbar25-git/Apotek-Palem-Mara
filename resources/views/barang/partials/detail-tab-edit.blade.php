@php
    $konsinyasiCat = collect($kategoris ?? [])->first(
        fn ($cat) => stripos((string) $cat->nama_kategori, 'konsinyasi') !== false
    );
@endphp

<form
    method="POST"
    action="{{ route('barang.update', $barang) }}"
    class="flex flex-col gap-3.5"
    data-detail-edit-form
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
            <select
                id="epJenis"
                name="jenis_barang"
                class="select-field"
                data-detail-jenis-select
                data-konsinyasi-cat-id="{{ $konsinyasiCat?->id_kategori ?? '' }}"
                required
            >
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
            <select id="epCat" name="id_kategori" class="select-field" data-detail-kategori-select required>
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
        @if ($canEditPrice)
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
        @endif
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t" style="border-color: var(--color-border);">
        <a
            href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
            class="btn btn-outline"
        >
            Batal
        </a>
        <button type="submit" class="btn btn-primary">
            Simpan Perubahan Data Obat
        </button>
    </div>
</form>
