
@extends('layouts.app')

@section('title', 'Penerimaan Barang Baru')
@section('page_title', 'Penerimaan Barang')
@section('page_subtitle', 'Catat barang masuk dari supplier dan rincian batch.')

@section('content')
<div class="space-y-5">

    <form method="POST" action="{{ route('penerimaan.store') }}" id="formPenerimaan">
        @csrf

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-bold mb-2">Periksa kembali data berikut:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- HEADER --}}
        <div class="rounded-xl border border-[#E2EAE5] bg-white p-5 space-y-4">
            <div>
                <h3 class="font-bold text-[#173D2D]">Informasi Penerimaan</h3>
                <p class="text-sm text-[#718078]">
                    Masukkan identitas transaksi dan supplier.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Nomor Penerimaan *
                    </label>
                    <input name="no_penerimaan"
                           value="{{ old('no_penerimaan') }}"
                           maxlength="30"
                           required
                           class="form-input w-full"
                           placeholder="Contoh: PB-2026-001">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Nomor Faktur *
                    </label>
                    <input name="no_faktur"
                           value="{{ old('no_faktur') }}"
                           maxlength="50"
                           required
                           class="form-input w-full">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Tanggal Penerimaan *
                    </label>
                    <input type="date"
                           name="tanggal"
                           value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                           required
                           class="form-input w-full">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Supplier *
                    </label>
                    <select name="id_supplier"
                            required
                            class="form-select w-full">
                        <option value="">Pilih supplier</option>
                        @foreach ($supplier as $item)
                            <option value="{{ $item->id_supplier }}"
                                @selected(old('id_supplier') == $item->id_supplier)>
                                {{ $item->nama_supplier }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Jenis Sumber *
                    </label>
                    <select name="jenis_sumber"
                            id="jenisSumber"
                            required
                            class="form-select w-full">
                        @foreach (['Faktur Kredit', 'COD', 'Konsinyasi'] as $jenis)
                            <option value="{{ $jenis }}"
                                @selected(old('jenis_sumber', 'Faktur Kredit') === $jenis)>
                                {{ $jenis }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="tenorContainer">
                    <label class="mb-1 block text-sm font-semibold">
                        Tenor (Hari) *
                    </label>
                    <input type="number"
                           name="tenor"
                           id="tenor"
                           min="0"
                           value="{{ old('tenor', 30) }}"
                           class="form-input w-full">
                </div>

            </div>

            <p class="text-xs text-[#849188]">
                Tanggal jatuh tempo dihitung otomatis oleh backend berdasarkan
                tanggal penerimaan dan tenor.
            </p>
        </div>

        {{-- ITEM --}}
        <div class="rounded-xl border border-[#E2EAE5] bg-white p-5 space-y-4">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-[#173D2D]">Rincian Barang Masuk</h3>
                    <p class="text-sm text-[#718078]">
                        Tambahkan barang beserta batch dan kedaluwarsanya.
                    </p>
                </div>

                <button type="button"
                        id="tambahItem"
                        class="btn btn-primary">
                    + Tambah Barang
                </button>
            </div>

            <div id="daftarItem" class="space-y-4"></div>

            <template id="templateItem">
                <div class="item-penerimaan rounded-xl border border-[#E2EAE5] p-4 space-y-4">

                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-[#176B43]">
                            Barang <span class="nomorItem"></span>
                        </h4>

                        <button type="button"
                                class="hapusItem text-sm font-semibold text-red-600">
                            Hapus
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">

                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-sm font-semibold">
                                Pilih Barang *
                            </label>
                            <select class="form-select w-full field-barang"
                                    name="detail[INDEX][id_barang]"
                                    required>
                                <option value="">Pilih barang</option>
                                @foreach ($barang as $b)
                                    <option value="{{ $b->id_barang }}"
                                            data-isi="{{ $b->isi_per_kemasan }}"
                                            data-beli="{{ $b->satuanBeli?->nama_satuan }}"
                                            data-jual="{{ $b->satuanJual?->nama_satuan }}"
                                            data-harga="{{ $b->harga_beli }}">
                                        {{ $b->kode_barang }} - {{ $b->nama_barang }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-[#849188] infoBarang"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                Nomor Batch *
                            </label>
                            <input name="detail[INDEX][nomor_batch]"
                                   maxlength="50"
                                   required
                                   class="form-input w-full"
                                   placeholder="Nomor batch">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                Tanggal Kedaluwarsa *
                            </label>
                            <input type="date"
                                   name="detail[INDEX][tanggal_kadaluarsa]"
                                   required
                                   class="form-input w-full">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                Jumlah Kemasan *
                            </label>
                            <input type="number"
                                   name="detail[INDEX][jumlah_kemasan]"
                                   min="1"
                                   value="1"
                                   required
                                   class="form-input w-full field-hitung">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                Harga per Kemasan *
                            </label>
                            <input type="number"
                                   name="detail[INDEX][harga_kemasan]"
                                   min="0"
                                   step="0.01"
                                   required
                                   class="form-input w-full field-hitung"
                                   placeholder="0">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                Diskon I (%)
                            </label>
                            <input type="number"
                                   name="detail[INDEX][diskon_1]"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="0"
                                   class="form-input w-full field-hitung">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                Diskon II (%)
                            </label>
                            <input type="number"
                                   name="detail[INDEX][diskon_2]"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="0"
                                   class="form-input w-full field-hitung">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold">
                                PPN (%)
                            </label>
                            <input type="number"
                                   name="detail[INDEX][ppn]"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="11"
                                   class="form-input w-full field-hitung">
                        </div>
                    </div>

                    {{-- HASIL PERHITUNGAN --}}
                    <div class="rounded-lg bg-[#F3F7F4] p-4">
                        <p class="mb-3 text-sm font-bold text-[#173D2D]">
                            Hasil Perhitungan
                        </p>

                        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                            <div>
                                <p class="text-xs text-[#718078]">
                                    Total Satuan Jual
                                </p>
                                <p class="font-bold hasil-jumlah">-</p>
                            </div>

                            <div>
                                <p class="text-xs text-[#718078]">
                                    Total Setelah Diskon
                                </p>
                                <p class="font-bold hasil-diskon">-</p>
                            </div>

                            <div>
                                <p class="text-xs text-[#718078]">
                                    Harga Beli/Satuan Jual
                                </p>
                                <p class="font-bold text-[#176B43] hasil-harga">-</p>
                            </div>

                            <div>
                                <p class="text-xs text-[#718078]">
                                    Subtotal
                                </p>
                                <p class="font-bold text-[#176B43] hasil-subtotal">-</p>
                            </div>
                        </div>
                    </div>

                </div>
            </template>
        </div>

        {{-- TOTAL --}}
        <div class="rounded-xl border border-[#E2EAE5] bg-white p-5">
            <h3 class="mb-3 font-bold text-[#173D2D]">
                Ringkasan Penerimaan
            </h3>

            <div class="flex items-center justify-between border-b border-[#E8EEE9] py-3">
                <span class="text-sm text-[#718078]">Jumlah jenis barang</span>
                <strong id="jumlahJenis">0</strong>
            </div>

            <div class="flex items-center justify-between py-4">
                <span class="font-bold text-[#173D2D]">
                    Total Penerimaan
                </span>
                <strong id="totalPenerimaan"
                        class="text-xl text-[#176B43]">
                    Rp 0
                </strong>
            </div>

            <p id="statusPreview" class="text-xs text-[#718078]">
                Perhitungan akan ditampilkan setelah preview berhasil.
            </p>
        </div>

        {{-- ACTION --}}
        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('penerimaan.index') }}"
               class="btn btn-secondary">
                Batal
            </a>

            <button type="button"
                    id="btnPreview"
                    class="btn btn-secondary">
                Hitung Ulang
            </button>

            <button type="submit"
                    id="btnSimpan"
                    class="btn btn-primary">
                Simpan Penerimaan
            </button>
        </div>

    </form>
</div>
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
                alert('Tambahkan minimal satu barang.');
                return;
            }

            for (const item of items) {
                const tanggal = item.querySelector('[name$="[tanggal_kadaluarsa]"]');

                if (tanggal.value && tanggal.value < document.querySelector('[name="tanggal"]').value) {
                    if (!confirm('Tanggal kedaluwarsa sudah lewat dari tanggal penerimaan. Tetap lanjutkan?')) {
                        return;
                    }
                }
            }

            await preview();

            if (!previewValid) {
                alert('Preview belum berhasil. Periksa kembali data penerimaan.');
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
