@extends('layouts.app')

@section('title', 'Penerimaan Barang Baru')
@section('page_title', 'Barang Masuk & Faktur')
@section('page_subtitle', 'Catat barang masuk dari supplier beserta nomor batch, kedaluwarsa, dan harga beli.')

@section('content')
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('penerimaan.index') }}" class="btn btn-outline btn-sm">
            <x-icon name="back" :size="14" />
            <span>Kembali ke Riwayat Barang Masuk</span>
        </a>
    </div>

    <form method="POST" action="{{ route('penerimaan.store') }}" id="formPenerimaan" class="flex flex-col gap-4">
        @csrf

        @if ($errors->any())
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
        @endif

        {{-- INFORMASI HEADER --}}
        <div class="card">
            <div class="panel-header">
                <div>
                    <div class="panel-title">Informasi Penerimaan</div>
                    <div class="panel-sub">Masukkan identitas transaksi, nomor faktur, supplier, dan jenis sumber barang masuk.</div>
                </div>
            </div>

            <div class="panel-body flex flex-col gap-3.5">
                <div class="grid-3">
                    <div class="form-group">
                        <label for="noPenerimaan">Nomor Penerimaan *</label>
                        <input
                            id="noPenerimaan"
                            name="no_penerimaan"
                            value="{{ old('no_penerimaan') }}"
                            maxlength="30"
                            required
                            class="input-field mono"
                            placeholder="Contoh: PB-2026-001"
                        />
                    </div>

                    <div class="form-group">
                        <label for="noFaktur">Nomor Faktur *</label>
                        <input
                            id="noFaktur"
                            name="no_faktur"
                            value="{{ old('no_faktur') }}"
                            maxlength="50"
                            required
                            class="input-field mono"
                            placeholder="Masukkan nomor faktur / referensi"
                        />
                    </div>

                    <div class="form-group">
                        <label for="tglPenerimaan">Tanggal Penerimaan *</label>
                        <input
                            id="tglPenerimaan"
                            type="date"
                            name="tanggal"
                            value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                            required
                            class="input-field"
                        />
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label for="idSupplier">Supplier *</label>
                        <select id="idSupplier" name="id_supplier" required class="select-field">
                            <option value="">Pilih supplier</option>
                            @foreach ($supplier as $item)
                                <option value="{{ $item->id_supplier }}" @selected((string) old('id_supplier') === (string) $item->id_supplier)>
                                    {{ $item->nama_supplier }} ({{ $item->jenis_supplier }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="jenisSumber">Jenis Sumber *</label>
                        <select name="jenis_sumber" id="jenisSumber" required class="select-field">
                            @foreach (['Faktur Kredit', 'COD', 'Konsinyasi'] as $jenis)
                                <option value="{{ $jenis }}" @selected(old('jenis_sumber', 'Faktur Kredit') === $jenis)>
                                    {{ $jenis }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" id="tenorContainer">
                        <label for="tenor">Tenor Kredit (Hari) *</label>
                        <input
                            type="number"
                            name="tenor"
                            id="tenor"
                            min="0"
                            value="{{ old('tenor', 30) }}"
                            class="input-field mono"
                        />
                        <span class="form-hint">Jatuh tempo dihitung otomatis dari tanggal penerimaan + tenor.</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- RINCIAN ITEM --}}
        <div class="card">
            <div class="panel-header">
                <div>
                    <div class="panel-title">Rincian Barang Masuk</div>
                    <div class="panel-sub">Tambahkan barang beserta nomor batch, tanggal kedaluwarsa, jumlah kemasan, dan harga.</div>
                </div>

                <button type="button" id="tambahItem" class="btn btn-tint btn-sm">
                    + Tambah Baris Item
                </button>
            </div>

            <div class="panel-body flex flex-col gap-3.5">
                <div id="daftarItem" class="flex flex-col gap-3.5"></div>

                <template id="templateItem">
                    <div
                        class="item-penerimaan rounded-xl border p-4 flex flex-col gap-3.5"
                        style="border-color: var(--color-border); background: var(--color-surface);"
                    >
                        <div class="flex items-center justify-between gap-2 pb-2 border-b" style="border-color: var(--color-border);">
                            <h4 class="font-extrabold text-[0.9rem]" style="color: var(--color-primary-ink);">
                                Item Barang #<span class="nomorItem"></span>
                            </h4>

                            <button type="button" class="hapusItem btn btn-outline btn-xs" style="color: var(--color-danger);">
                                <x-icon name="x" :size="13" />
                                <span>Hapus</span>
                            </button>
                        </div>

                        <div class="grid-3">
                            <div class="form-group" style="grid-column: span 2;">
                                <label>Pilih Barang *</label>
                                <select class="select-field field-barang" name="detail[INDEX][id_barang]" required>
                                    <option value="">Pilih barang</option>
                                    @foreach ($barang as $b)
                                        <option
                                            value="{{ $b->id_barang }}"
                                            data-isi="{{ $b->isi_per_kemasan }}"
                                            data-beli="{{ $b->satuanBeli?->nama_satuan }}"
                                            data-jual="{{ $b->satuanJual?->nama_satuan }}"
                                            data-harga="{{ $b->harga_beli }}"
                                        >
                                            {{ $b->kode_barang }} — {{ $b->nama_barang }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="form-hint infoBarang"></span>
                            </div>

                            <div class="form-group">
                                <label>Nomor Batch *</label>
                                <input
                                    name="detail[INDEX][nomor_batch]"
                                    maxlength="50"
                                    required
                                    class="input-field mono"
                                    placeholder="Nomor batch"
                                />
                            </div>
                        </div>

                        <div class="grid-3">
                            <div class="form-group">
                                <label>Tanggal Kedaluwarsa *</label>
                                <input
                                    type="date"
                                    name="detail[INDEX][tanggal_kadaluarsa]"
                                    required
                                    class="input-field"
                                />
                            </div>

                            <div class="form-group">
                                <label>Jumlah Kemasan *</label>
                                <input
                                    type="number"
                                    name="detail[INDEX][jumlah_kemasan]"
                                    min="1"
                                    value="1"
                                    required
                                    class="input-field mono field-hitung"
                                />
                            </div>

                            <div class="form-group">
                                <label>Harga per Kemasan (Rp) *</label>
                                <input
                                    type="number"
                                    name="detail[INDEX][harga_kemasan]"
                                    min="0"
                                    step="0.01"
                                    required
                                    class="input-field mono field-hitung"
                                    placeholder="0"
                                />
                            </div>
                        </div>

                        <div class="grid-3">
                            <div class="form-group">
                                <label>Diskon I (%)</label>
                                <input
                                    type="number"
                                    name="detail[INDEX][diskon_1]"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value="0"
                                    class="input-field mono field-hitung"
                                />
                            </div>

                            <div class="form-group">
                                <label>Diskon II (%)</label>
                                <input
                                    type="number"
                                    name="detail[INDEX][diskon_2]"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value="0"
                                    class="input-field mono field-hitung"
                                />
                            </div>

                            <div class="form-group">
                                <label>PPN (%)</label>
                                <input
                                    type="number"
                                    name="detail[INDEX][ppn]"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value="11"
                                    class="input-field mono field-hitung"
                                />
                            </div>
                        </div>

                        <div
                            class="rounded-lg border p-3.5"
                            style="background: var(--color-bg); border-color: var(--color-border);"
                        >
                            <div class="text-[0.78rem] font-extrabold text-pharmacy-text mb-2">
                                Hasil Perhitungan Item
                            </div>
                            <div class="grid-4">
                                <div>
                                    <div class="text-[0.72rem] text-pharmacy-muted">Total Satuan Jual</div>
                                    <div class="font-bold mono hasil-jumlah">-</div>
                                </div>
                                <div>
                                    <div class="text-[0.72rem] text-pharmacy-muted">Total Setelah Diskon</div>
                                    <div class="font-bold mono hasil-diskon">-</div>
                                </div>
                                <div>
                                    <div class="text-[0.72rem] text-pharmacy-muted">Harga Beli / Satuan Jual</div>
                                    <div class="font-extrabold mono hasil-harga" style="color: var(--color-primary-ink);">-</div>
                                </div>
                                <div>
                                    <div class="text-[0.72rem] text-pharmacy-muted">Subtotal</div>
                                    <div class="font-extrabold mono hasil-subtotal" style="color: var(--color-primary-ink);">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- RINGKASAN & AKSI --}}
        <div class="card">
            <div class="panel-header">
                <div>
                    <div class="panel-title">Ringkasan Penerimaan</div>
                    <div id="statusPreview" class="panel-sub">Perhitungan akan ditampilkan setelah preview berhasil.</div>
                </div>
                <div class="text-right">
                    <div class="text-[0.74rem] text-pharmacy-muted">
                        Total Penerimaan (<strong id="jumlahJenis">0</strong> jenis barang)
                    </div>
                    <strong id="totalPenerimaan" class="mono text-[1.25rem]" style="color: var(--color-primary-ink);">
                        Rp 0
                    </strong>
                </div>
            </div>

            <div class="panel-body flex flex-wrap justify-end gap-2">
                <a href="{{ route('penerimaan.index') }}" class="btn btn-outline btn-sm">Batal</a>
                <button type="button" id="btnPreview" class="btn btn-tint btn-sm">Hitung Ulang</button>
                <button type="submit" id="btnSimpan" class="btn btn-primary btn-sm">Simpan Barang Masuk</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const daftar = document.getElementById('daftarItem');
    const template = document.getElementById('templateItem');
    const tambah = document.getElementById('tambahItem');
    const jenis = document.getElementById('jenisSumber');
    const tenor = document.getElementById('tenor');
    const tenorContainer = document.getElementById('tenorContainer');

    const previewUrl = @json(route('penerimaan.preview'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    let nextIndex = 0;
    let previewValid = false;
    let timerPreview = null;

    const rupiah = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 2
    }).format(Number(value || 0));

    function updateNomor() {
        daftar.querySelectorAll('.item-penerimaan').forEach((item, i) => {
            item.querySelector('.nomorItem').textContent = i + 1;
        });

        document.getElementById('jumlahJenis').textContent =
            daftar.querySelectorAll('.item-penerimaan').length;
    }

    function tambahItem() {
        const index = nextIndex++;
        const html = template.innerHTML.replaceAll('INDEX', index);

        daftar.insertAdjacentHTML('beforeend', html);
        updateNomor();
        previewValid = false;
    }

    tambah.addEventListener('click', tambahItem);

    daftar.addEventListener('click', event => {
        if (event.target.closest('.hapusItem')) {
            event.target.closest('.item-penerimaan').remove();
            updateNomor();
            previewValid = false;
            jadwalkanPreview();
        }
    });

    jenis.addEventListener('change', () => {
        const kredit = jenis.value === 'Faktur Kredit';
        tenorContainer.hidden = !kredit;
        tenor.required = kredit;
        previewValid = false;
    });

    daftar.addEventListener('change', event => {
        const item = event.target.closest('.item-penerimaan');
        if (!item) return;

        if (event.target.matches('.field-barang')) {
            const option = event.target.selectedOptions[0];
            const info = item.querySelector('.infoBarang');

            if (option.value) {
                info.textContent =
                    `1 kemasan = ${option.dataset.isi} ${option.dataset.jual}; ` +
                    `Satuan beli: ${option.dataset.beli}`;

                const harga = item.querySelector('[name$="[harga_kemasan]"]');

                if (!harga.value && Number(option.dataset.harga) > 0) {
                    harga.value = option.dataset.harga;
                }
            } else {
                info.textContent = '';
            }
        }

        jadwalkanPreview();
    });

    daftar.addEventListener('input', event => {
        if (event.target.matches('.field-hitung')) {
            jadwalkanPreview();
        }
    });

    function jadwalkanPreview() {
        previewValid = false;
        clearTimeout(timerPreview);
        timerPreview = setTimeout(preview, 500);
    }

    function ambilData() {
        const items = [...daftar.querySelectorAll('.item-penerimaan')];

        return items.map(item => {
            const value = suffix => item.querySelector(`[name$="${suffix}"]`)?.value;

            return {
                id_barang: value('[id_barang]'),
                jumlah_kemasan: value('[jumlah_kemasan]'),
                harga_kemasan: value('[harga_kemasan]'),
                diskon_1: value('[diskon_1]') || 0,
                diskon_2: value('[diskon_2]') || 0,
                ppn: value('[ppn]') || 0
            };
        });
    }

    async function preview() {
        const items = [...daftar.querySelectorAll('.item-penerimaan')];

        if (!items.length) {
            document.getElementById('totalPenerimaan').textContent = rupiah(0);
            return;
        }

        const data = ambilData();

        const lengkap = data.every(item =>
            item.id_barang &&
            Number(item.jumlah_kemasan) >= 1 &&
            item.harga_kemasan !== '' &&
            Number(item.harga_kemasan) >= 0
        );

        if (!lengkap) {
            document.getElementById('statusPreview').textContent =
                'Lengkapi pilihan barang, jumlah, dan harga untuk menghitung.';
            return;
        }

        const status = document.getElementById('statusPreview');
        status.textContent = 'Menghitung...';

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ detail: data })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error('Perhitungan tidak berhasil.');
            }

            result.data.items.forEach((hasil, index) => {
                const item = items[index];

                item.querySelector('.hasil-jumlah').textContent =
                    Number(hasil.total_satuan_jual).toLocaleString('id-ID');

                item.querySelector('.hasil-diskon').textContent =
                    rupiah(hasil.total_setelah_diskon);

                item.querySelector('.hasil-harga').textContent =
                    rupiah(hasil.harga_beli_satuan);

                item.querySelector('.hasil-subtotal').textContent =
                    rupiah(hasil.subtotal);
            });

            document.getElementById('totalPenerimaan').textContent =
                rupiah(result.data.total_penerimaan);

            status.textContent = 'Preview berhasil dihitung oleh server.';
            previewValid = true;

        } catch (error) {
            previewValid = false;
            status.textContent =
                'Preview gagal. Periksa input dan koneksi, lalu coba hitung ulang.';
        }
    }

    document.getElementById('btnPreview')
        .addEventListener('click', preview);

    document.getElementById('formPenerimaan')
        .addEventListener('submit', async event => {
            event.preventDefault();

            const items = daftar.querySelectorAll('.item-penerimaan');

            if (!items.length) {
                window.showToast?.('Tambahkan minimal satu barang.', 'error');
                return;
            }

            await preview();

            if (!previewValid) {
                window.showToast?.('Preview belum berhasil. Periksa kembali data penerimaan.', 'error');
                return;
            }

            event.target.submit();
        });

    tambahItem();
    tenorContainer.hidden = jenis.value !== 'Faktur Kredit';
    tenor.required = jenis.value === 'Faktur Kredit';
});
</script>
@endpush
