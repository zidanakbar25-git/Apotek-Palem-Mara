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

        $exportQuery = array_filter([
            'supplier' => $activeSupplierId,
            'pemicu' => $activePemicu !== '' ? $activePemicu : null,
            'search' => $activeSearch !== '' ? $activeSearch : null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        $hasActiveFilter = $exportQuery !== [];
        $bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    @endphp

    @if ($errors->any())
        <x-alert variant="danger" icon="alert">
            {{ $errors->first() }}
        </x-alert>
    @endif

    <div
        id="daftarBelanjaRoot"
        class="flex flex-col gap-4"
        data-printed-by="{{ $printedBy }}"
        data-printed-at="{{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB"
    >
        {{-- Ringkasan KPI Daftar Belanja --}}
        <div class="kpi-grid">
            <x-kpi-card
                label="Item Perlu Dipesan"
                :value="$summary['total_items'].' item'"
                :sub="$summary['total_suppliers'].' supplier utama • Est. '.$rp($summary['estimasi_total'])"
                icon="cart"
                variant="success"
            />
            <x-kpi-card
                label="Stok Habis (0)"
                :value="$summary['count_habis'].' obat'"
                sub="Prioritas utama pemesanan ulang"
                icon="alert"
                variant="danger"
            />
            <x-kpi-card
                label="Stok Menipis"
                :value="$summary['count_menipis'].' obat'"
                sub="Stok aktif <= batas stok minimum"
                icon="box"
                variant="warning"
            />
            <x-kpi-card
                label="Ada Batch Kedaluwarsa"
                :value="$summary['count_kedaluwarsa'].' obat'"
                :sub="$summary['total_expired_batches'].' batch ED masih memiliki sisa stok'"
                icon="clock"
                variant="danger"
            />
        </div>

        {{-- Filter & Aksi Cetak / Ekspor Global --}}
        <div class="card">
            <div class="panel-header">
                <div>
                    <div class="panel-title">Daftar Belanja Otomatis per Supplier</div>
                    <div class="panel-sub">
                        Otomatis memuat barang aktif dengan stok habis (0), menipis (&le; stok minimum), atau memiliki batch kedaluwarsa.
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="btn btn-outline btn-sm"
                        data-print-daftar-belanja="all"
                        @disabled($groups->isEmpty())
                    >
                        <x-icon name="print" :size="15" />
                        <span>Cetak Browser</span>
                    </button>

                    <a
                        href="{{ route('belanja.export.pdf', $exportQuery) }}"
                        class="btn btn-tint btn-sm"
                    >
                        <x-icon name="download" :size="15" />
                        <span>Ekspor PDF</span>
                    </a>

                    <a
                        href="{{ route('belanja.export.excel', $exportQuery) }}"
                        class="btn btn-primary btn-sm"
                    >
                        <x-icon name="download" :size="15" />
                        <span>Ekspor Excel</span>
                    </a>
                </div>
            </div>

            <div class="toolbar">
                <form method="GET" action="{{ route('belanja.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
                    <input
                        type="text"
                        name="search"
                        value="{{ $activeSearch }}"
                        class="input-field input-sm"
                        style="max-width: 260px;"
                        placeholder="Cari obat, kode, kandungan, supplier..."
                        aria-label="Cari item daftar belanja"
                    />

                    <select
                        name="supplier"
                        class="select-field input-sm"
                        style="max-width: 220px;"
                        aria-label="Filter supplier utama"
                        onchange="this.form.submit()"
                    >
                        <option value="">Semua Supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option
                                value="{{ $supplier->id_supplier }}"
                                @selected((int) $activeSupplierId === (int) $supplier->id_supplier)
                            >
                                {{ $supplier->nama_supplier }}
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="pemicu"
                        class="select-field input-sm"
                        style="max-width: 195px;"
                        aria-label="Filter alasan pemicu"
                        onchange="this.form.submit()"
                    >
                        <option value="">Semua Alasan Pemicu</option>
                        @foreach ($pemicuOptions as $pemicuOpt)
                            <option value="{{ $pemicuOpt }}" @selected($activePemicu === $pemicuOpt)>
                                {{ $pemicuOpt }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-tint btn-sm">
                        <x-icon name="search" :size="14" />
                        <span>Terapkan</span>
                    </button>

                    @if ($hasActiveFilter)
                        <a href="{{ route('belanja.index') }}" class="btn btn-outline btn-sm">
                            Reset
                        </a>
                    @endif
                </form>

                <div class="text-[0.78rem] text-pharmacy-muted">
                    Total Rencana: <strong class="mono text-pharmacy-text" data-global-total-qty>{{ $summary['total_rencana_qty'] }}</strong> unit
                    &bull; Estimasi: <strong class="mono text-pharmacy-primary-ink" data-global-total-est>{{ $rp($summary['estimasi_total']) }}</strong>
                </div>
            </div>
        </div>

        {{-- Kelompok per Supplier Utama --}}
        @forelse ($groups as $group)
            @php
                $supplierExportQuery = array_merge($exportQuery, ['supplier' => $group['id_supplier']]);
            @endphp
            <section
                class="card"
                data-supplier-group="{{ $group['id_supplier'] }}"
                data-supplier-name="{{ $group['nama_supplier'] }}"
                data-supplier-code="{{ $group['kode_supplier'] }}"
                data-supplier-type="{{ $group['jenis_supplier'] }}"
                data-supplier-contact="{{ $group['kontak'] }}"
            >
                <div class="panel-header">
                    <div class="flex flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-icon name="truck" :size="17" class="text-pharmacy-primary-ink" />
                            <h2 class="panel-title">{{ $group['nama_supplier'] }}</h2>
                            <span class="mono text-[0.74rem] font-bold text-pharmacy-muted">({{ $group['kode_supplier'] }})</span>
                            <x-badge :variant="$group['badge_variant']">{{ $group['jenis_supplier'] }}</x-badge>
                            <x-badge variant="muted">{{ $group['total_items'] }} item</x-badge>
                        </div>
                        <div class="panel-sub">
                            Kontak: <strong>{{ $group['kontak'] }}</strong>
                            @if ($group['jenis_supplier'] === 'Kredit' && $group['tenor_kredit'] > 0)
                                &bull; Tenor Kredit: <strong>{{ $group['tenor_kredit'] }} hari</strong>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            class="btn btn-outline btn-xs"
                            data-print-daftar-belanja="{{ $group['id_supplier'] }}"
                        >
                            <x-icon name="print" :size="13" />
                            <span>Cetak</span>
                        </button>
                        <a
                            href="{{ route('belanja.export.pdf', $supplierExportQuery) }}"
                            class="btn btn-outline btn-xs"
                        >
                            PDF
                        </a>
                        <a
                            href="{{ route('belanja.export.excel', $supplierExportQuery) }}"
                            class="btn btn-outline btn-xs"
                        >
                            Excel
                        </a>
                    </div>
                </div>

                <form method="POST" action="{{ route('belanja.qty.bulk') }}" data-supplier-qty-form>
                    @csrf
                    @method('PUT')

                    <div class="table-wrap">
                        <table class="table-apm">
                            <thead>
                                <tr>
                                    <th>Obat / Barang</th>
                                    <th>Stok &amp; Batas Min</th>
                                    <th>Alasan Pemicu</th>
                                    <th class="text-right">Usulan Awal</th>
                                    <th class="text-right" style="min-width: 145px;">Jumlah Beli</th>
                                    <th class="text-right">Est. Subtotal</th>
                                    <th class="text-right">Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($group['items'] as $item)
                                    @php
                                        $expiredBatchPayload = $item['expired_batches']->map(static function ($batch) use ($bulanSingkat, $item): array {
                                            $ed = $batch->tanggal_kadaluarsa;
                                            $edLabel = $ed ? $bulanSingkat[$ed->month - 1].' '.$ed->year : '-';

                                            return [
                                                'id' => $batch->id_batch_barang,
                                                'nomor_batch' => $batch->nomor_batch,
                                                'ed_label' => $edLabel,
                                                'stok' => (int) $batch->stok,
                                                'satuan' => $item['satuan_jual'],
                                                'action' => route('stok.quarantine', $batch),
                                            ];
                                        })->values()->all();
                                    @endphp
                                    <tr
                                        data-belanja-row
                                        data-kode="{{ $item['kode_barang'] }}"
                                        data-nama="{{ $item['nama_barang'] }}"
                                        data-satuan="{{ $item['satuan_jual'] }}"
                                        data-stok-aktif="{{ $item['stok_aktif'] }}"
                                        data-stok-min="{{ $item['stok_minimum'] }}"
                                        data-pemicu="{{ $item['pemicu_labels'] }}"
                                        data-usulan="{{ $item['usulan_qty'] }}"
                                        data-harga-beli="{{ (float) $item['harga_beli'] }}"
                                    >
                                        <td>
                                            <div class="font-bold text-pharmacy-text">
                                                <a
                                                    href="{{ route('barang.show', ['barang' => $item['barang'], 'tab' => 'ringkasan']) }}"
                                                    class="hover:underline"
                                                >
                                                    {{ $item['nama_barang'] }}
                                                </a>
                                            </div>
                                            <div class="text-[0.73rem] text-pharmacy-muted">
                                                <span class="mono">{{ $item['kode_barang'] }}</span>
                                                &bull; {{ $item['kandungan'] }}
                                            </div>
                                            @if ($item['isi_per_kemasan'] > 1)
                                                <div class="text-[0.7rem] text-pharmacy-muted">
                                                    1 {{ $item['satuan_beli'] }} = {{ $item['isi_per_kemasan'] }} {{ $item['satuan_jual'] }}
                                                </div>
                                            @endif
                                        </td>

                                        <td>
                                            <div class="mono text-[0.82rem]">
                                                Aktif:
                                                <strong style="color: {{ $item['stok_aktif'] <= 0 ? 'var(--color-danger)' : ($item['stok_aktif'] <= $item['stok_minimum'] ? 'var(--color-warning)' : 'var(--color-text-primary)') }};">
                                                    {{ $item['stok_aktif'] }} {{ $item['satuan_jual'] }}
                                                </strong>
                                            </div>
                                            <div class="text-[0.72rem] text-pharmacy-muted mono">
                                                Min: {{ $item['stok_minimum'] }} {{ $item['satuan_jual'] }}
                                            </div>
                                            @if ($item['has_expired'])
                                                <div class="mt-1 flex flex-col gap-0.5">
                                                    @foreach ($item['expired_batches'] as $edBatch)
                                                        @php
                                                            $edDate = $edBatch->tanggal_kadaluarsa;
                                                            $edText = $edDate ? $bulanSingkat[$edDate->month - 1].' '.$edDate->year : '-';
                                                        @endphp
                                                        <div class="text-[0.71rem] font-semibold" style="color: var(--color-danger);">
                                                            ED: <span class="mono">{{ $edBatch->nomor_batch }}</span> ({{ $edText }} &bull; {{ $edBatch->stok }} {{ $item['satuan_jual'] }})
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>

                                        <td>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($item['pemicu_list'] as $trigger)
                                                    <x-badge :variant="$trigger['variant']">{{ $trigger['label'] }}</x-badge>
                                                @endforeach
                                            </div>
                                        </td>

                                        <td class="text-right mono text-pharmacy-muted">
                                            <div>{{ $item['usulan_qty'] }} {{ $item['satuan_jual'] }}</div>
                                            @if ($item['is_qty_edited'])
                                                <span class="text-[0.69rem] font-semibold text-pharmacy-primary-ink">Diedit manual</span>
                                            @endif
                                        </td>

                                        <td class="text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <input
                                                    type="number"
                                                    name="quantities[{{ $item['id_barang'] }}]"
                                                    value="{{ old('quantities.'.$item['id_barang'], $item['rencana_qty']) }}"
                                                    min="1"
                                                    max="100000"
                                                    step="1"
                                                    class="input-field input-sm mono text-right"
                                                    style="width: 86px;"
                                                    aria-label="Jumlah beli untuk {{ $item['nama_barang'] }}"
                                                    data-qty-input
                                                    @disabled(! $canManage)
                                                />
                                                <span class="text-[0.74rem] text-pharmacy-muted">{{ $item['satuan_jual'] }}</span>
                                            </div>
                                        </td>

                                        <td class="text-right mono">
                                            <strong data-row-subtotal>{{ $rp($item['estimasi_subtotal']) }}</strong>
                                            <div class="text-[0.7rem] text-pharmacy-muted">
                                                @ {{ $rp($item['harga_beli']) }}
                                            </div>
                                        </td>

                                        <td class="text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                @if ($item['has_expired'])
                                                    @if ($canQuarantine)
                                                        <button
                                                            type="button"
                                                            class="btn btn-danger btn-xs"
                                                            data-open-quarantine-belanja
                                                            data-barang="{{ $item['nama_barang'] }}"
                                                            data-batches='@json($expiredBatchPayload)'
                                                        >
                                                            Keluarkan Batch ED
                                                        </button>
                                                    @else
                                                        <span class="text-[0.72rem] text-pharmacy-muted" title="Pengeluaran batch ED khusus Apoteker">
                                                            ED: Khusus Apoteker
                                                        </span>
                                                    @endif
                                                @else
                                                    <a
                                                        href="{{ route('barang.show', ['barang' => $item['barang'], 'tab' => 'ringkasan']) }}"
                                                        class="btn btn-outline btn-xs"
                                                    >
                                                        Detail
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="toolbar" style="border-top: 1px solid var(--color-border); border-bottom: none;">
                        <div class="text-[0.8rem] text-pharmacy-muted">
                            Subtotal <strong class="text-pharmacy-text">{{ $group['nama_supplier'] }}</strong>:
                            <strong class="mono text-pharmacy-text" data-supplier-total-qty>{{ $group['total_qty'] }}</strong> unit
                            &bull; Estimasi:
                            <strong class="mono text-pharmacy-primary-ink" data-supplier-total-est>{{ $rp($group['estimasi_total']) }}</strong>
                        </div>

                        @if ($canManage)
                            <button type="submit" class="btn btn-primary btn-sm">
                                <x-icon name="check" :size="14" />
                                <span>Simpan Jumlah Beli</span>
                            </button>
                        @endif
                    </div>
                </form>
            </section>
        @empty
            <div class="card">
                <div class="empty-state">
                    <x-icon name="check" :size="28" class="text-pharmacy-primary-ink" />
                    <div class="font-bold text-pharmacy-text">
                        @if ($hasActiveFilter)
                            Tidak ada item Daftar Belanja yang cocok dengan filter aktif.
                        @else
                            Semua stok barang aktif dalam kondisi aman dan tidak ada batch kedaluwarsa.
                        @endif
                    </div>
                    @if ($hasActiveFilter)
                        <a href="{{ route('belanja.index') }}" class="btn btn-outline btn-sm">Reset Filter</a>
                    @endif
                </div>
            </div>
        @endforelse

        <x-alert variant="info" icon="clipboard">
            <span>
                <strong>Catatan Usulan Qty (TBC):</strong> Usulan jumlah beli awal dihitung otomatis berdasarkan target
                {{ (int) config('apotek.daftar_belanja.target_stok_multiplier', 2) }}&times; stok minimum dikurangi stok aktif
                @if (config('apotek.daftar_belanja.include_expired_replacement', true))
                    ditambah penggantian stok batch kedaluwarsa
                @endif
                (dapat diubah di <code>config/apotek.php</code>). Anda bebas menyesuaikan jumlah beli sebelum menyimpan, mencetak, atau mengekspor.
            </span>
        </x-alert>
    </div>

    {{-- Modal Keluarkan Batch Kedaluwarsa dari Daftar Belanja (Khusus Apoteker / stok:quarantine_ed) --}}
    @if ($canQuarantine)
        <x-modal id="belanjaQuarantineModal" title="Keluarkan Batch Kedaluwarsa" maxWidth="460px">
            <form id="belanjaQuarantineForm" method="POST" action="" class="flex flex-col gap-3">
                @csrf
                <input type="hidden" name="redirect_to" value="belanja" />

                <div class="p-3 rounded-lg border border-pharmacy-border bg-pharmacy-bg text-[0.82rem]">
                    <div class="font-bold text-pharmacy-text" id="belanjaQuarantineBarang">-</div>
                    <div class="text-pharmacy-muted mt-0.5" id="belanjaQuarantineBatchSummary">-</div>
                </div>

                <div class="form-group mb-0" id="belanjaQuarantineBatchSelectWrap">
                    <label for="belanja_quarantine_batch">Pilih Batch Kedaluwarsa</label>
                    <select id="belanja_quarantine_batch" class="select-field" required></select>
                </div>

                <div class="form-group mb-0">
                    <label for="belanja_quarantine_tindakan">Alasan Pengeluaran (Wajib)</label>
                    <select id="belanja_quarantine_tindakan" name="tindakan" class="select-field" required>
                        <option value="Dimusnahkan">Dimusnahkan</option>
                        <option value="Diretur ke Supplier">Diretur ke Supplier</option>
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label for="belanja_quarantine_catatan">Catatan Tambahan (Opsional)</label>
                    <input
                        type="text"
                        id="belanja_quarantine_catatan"
                        name="catatan"
                        class="input-field"
                        placeholder="Misal: Berita acara pemusnahan / nomor retur supplier"
                    />
                </div>

                <div class="text-[0.74rem] text-pharmacy-muted">
                    Tindakan ini akan menolkan stok batch, mengaktifkan status karantina, mencatat mutasi ke <strong>Kartu Stok</strong> dan <strong>Activity Log</strong> secara atomik, serta otomatis memperbarui Daftar Belanja.
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="belanjaQuarantineModal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-danger btn-sm">
                        Keluarkan &amp; Nolkan Stok
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
