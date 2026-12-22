@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
        $canQuarantine = $currentUser->hasPermission('stok:quarantine_ed');
        $bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    @endphp

    @if ($errors->any())
        <x-alert variant="danger" icon="alert">
            {{ $errors->first() }}
        </x-alert>
    @endif

    <div class="sub-tabs" role="tablist" aria-label="Navigasi Stok Batch dan Kartu Stok">
        <a
            href="{{ route('stok.index', ['tab' => 'batch']) }}"
            class="sub-tab {{ $activeTab === 'batch' ? 'active' : '' }}"
            role="tab"
            aria-selected="{{ $activeTab === 'batch' ? 'true' : 'false' }}"
        >
            <x-icon name="layers" :size="15" />
            <span>Stok per Batch &amp; Kedaluwarsa</span>
        </a>
        <a
            href="{{ route('stok.index', ['tab' => 'kartu', 'barang' => $selectedBarang?->id_barang]) }}"
            class="sub-tab {{ $activeTab === 'kartu' ? 'active' : '' }}"
            role="tab"
            aria-selected="{{ $activeTab === 'kartu' ? 'true' : 'false' }}"
        >
            <x-icon name="clipboard" :size="15" />
            <span>Kartu Stok</span>
        </a>
    </div>

    @if ($activeTab === 'batch')
        <div class="card">
            <div class="panel-header flex-col items-start gap-3">
                <div>
                    <div class="panel-title">Stok per Batch &amp; Status Kedaluwarsa</div>
                    <div class="panel-sub">
                        Batch habis atau kedaluwarsa dapat ditindaklanjuti atau dikeluarkan (karantina ED) agar tidak ikut terjual.
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('stok.expired') }}" class="btn btn-primary btn-sm">
                        <x-icon name="clock" :size="15" />
                        Batch Kedaluwarsa ({{ $expiredCount }})
                    </a>
                    <a href="{{ route('stok.index', ['tab' => 'kartu']) }}" class="btn btn-outline btn-sm">
                        Lihat Kartu Stok
                    </a>
                </div>
            </div>

            <div class="table-wrap">
                <table class="table-apm">
                    <thead>
                        <tr>
                            <th>OBAT / BARANG</th>
                            <th>NO. BATCH</th>
                            <th>KEDALUWARSA</th>
                            <th>STOK BATCH</th>
                            <th>STATUS BATCH</th>
                            <th class="text-right">TINDAK LANJUT</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($batches as $batch)
                            @php
                                $barang = $batch->barang;
                                $satuanNama = $barang?->satuanJual?->nama_satuan ?? 'unit';
                                $expDate = $batch->tanggal_kadaluarsa;
                                $expLabel = $expDate ? $bulanSingkat[$expDate->month - 1].' '.$expDate->year : '-';

                                $isEd = $batch->isExpired() || $batch->status_karantina;
                                $isNearEd = ! $isEd && $batch->stok > 0 && $expDate && $expDate->copy()->endOfMonth()->lte($nearEdThreshold);

                                if ($isEd) {
                                    $statusText = 'Kedaluwarsa (Blokir Jual)';
                                    $statusVariant = 'danger';
                                } elseif ($batch->stok <= 0) {
                                    $statusText = 'Stok Habis';
                                    $statusVariant = 'danger';
                                } elseif ($isNearEd) {
                                    $statusText = 'Near-ED (<90 hari)';
                                    $statusVariant = 'warning';
                                } else {
                                    $statusText = 'Aman (Layak Jual)';
                                    $statusVariant = 'success';
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-bold text-pharmacy-text">{{ $barang?->nama_barang ?? '-' }}</div>
                                    <div class="text-[0.75rem] text-pharmacy-muted">
                                        <span class="mono">{{ $barang?->kode_barang ?? '-' }}</span>
                                        &bull; Min: {{ $barang?->stok_minimum ?? 0 }} {{ $satuanNama }}
                                    </div>
                                </td>
                                <td class="mono font-bold text-pharmacy-text">{{ $batch->nomor_batch }}</td>
                                <td class="text-pharmacy-text">{{ $expLabel }}</td>
                                <td class="font-bold text-pharmacy-text">{{ $batch->stok }} {{ $satuanNama }}</td>
                                <td>
                                    <x-badge :variant="$statusVariant">{{ $statusText }}</x-badge>
                                </td>
                                <td>
                                    <div class="flex justify-end items-center gap-2">
                                        @if ($isEd && $batch->stok > 0 && $canQuarantine)
                                            <button
                                                type="button"
                                                class="btn btn-tint btn-xs js-quarantine-btn"
                                                data-action="{{ route('stok.quarantine', $batch) }}"
                                                data-barang="{{ $barang?->nama_barang ?? '-' }}"
                                                data-batch="{{ $batch->nomor_batch }}"
                                                data-stok="{{ $batch->stok }} {{ $satuanNama }}"
                                            >
                                                Keluarkan ED
                                            </button>
                                        @endif

                                        @if ($barang)
                                            <a
                                                href="{{ route('stok.index', ['tab' => 'kartu', 'barang' => $barang->id_barang]) }}"
                                                class="btn btn-outline btn-xs"
                                            >
                                                Kartu Stok
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-8 text-pharmacy-muted">
                                    Belum ada data batch barang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card">
            <div class="panel-header flex-wrap">
                <div>
                    <div class="panel-title">
                        Kartu Stok: {{ $selectedBarang?->nama_barang ?? 'Pilih Barang' }}
                    </div>
                    <div class="panel-sub">
                        Riwayat mutasi masuk, keluar, saldo, referensi, dan petugas.
                    </div>
                </div>

                @if ($allBarang->isNotEmpty())
                    <form method="GET" action="{{ route('stok.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" value="kartu" />
                        <select
                            name="barang"
                            class="input-field"
                            style="min-height: 38px; min-width: 260px;"
                            aria-label="Pilih barang untuk kartu stok"
                            onchange="this.form.submit()"
                        >
                            @foreach ($allBarang as $barangOption)
                                <option
                                    value="{{ $barangOption->id_barang }}"
                                    @selected($selectedBarang?->id_barang === $barangOption->id_barang)
                                >
                                    {{ $barangOption->kode_barang }}: {{ $barangOption->nama_barang }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>

            <div class="table-wrap">
                <table class="table-apm">
                    <thead>
                        <tr>
                            <th>WAKTU</th>
                            <th>JENIS MUTASI</th>
                            <th>REFERENSI</th>
                            <th class="text-right">MASUK</th>
                            <th class="text-right">KELUAR</th>
                            <th class="text-right">SALDO</th>
                            <th>PETUGAS</th>
                            <th>KETERANGAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($mutasi as $row)
                            @php
                                $jenisBadge = match ($row->jenis_mutasi) {
                                    'Barang Masuk', 'Pembatalan', 'Retur Penjualan' => 'success',
                                    'Penjualan' => 'info',
                                    'Opname' => 'warning',
                                    'Karantina ED', 'Retur Supplier' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <tr>
                                <td class="mono text-[0.8rem] text-pharmacy-text">
                                    {{ $row->tanggal?->timezone('Asia/Jakarta')->format('Y-m-d H:i') }}
                                </td>
                                <td>
                                    <x-badge :variant="$jenisBadge">{{ $row->jenis_mutasi }}</x-badge>
                                </td>
                                <td class="mono font-bold text-pharmacy-text">{{ $row->no_referensi }}</td>
                                <td class="text-right font-bold" style="color: var(--color-success);">
                                    {{ $row->qty_masuk > 0 ? '+' . $row->qty_masuk : '-' }}
                                </td>
                                <td class="text-right font-bold" style="color: var(--color-danger);">
                                    {{ $row->qty_keluar > 0 ? '-' . $row->qty_keluar : '-' }}
                                </td>
                                <td class="text-right font-extrabold text-pharmacy-text">{{ $row->stok_sesudah }}</td>
                                <td class="text-pharmacy-text">{{ $row->user?->nama_lengkap ?? '-' }}</td>
                                <td class="text-pharmacy-muted text-[0.8rem]">
                                    {{ $row->keterangan ?: ($row->batchBarang ? 'Batch ' . $row->batchBarang->nomor_batch : '-') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-8 text-pharmacy-muted">
                                    Belum ada riwayat mutasi kartu stok untuk barang ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($canQuarantine)
        <x-modal id="quarantineModal" title="Keluarkan Batch Kedaluwarsa" maxWidth="440px">
            <form id="quarantineForm" method="POST" action="" class="flex flex-col gap-3">
                @csrf

                <div class="p-3 rounded-lg border border-pharmacy-border bg-pharmacy-bg text-[0.82rem]">
                    <div class="font-bold text-pharmacy-text" id="quarantineBarang">-</div>
                    <div class="text-pharmacy-muted mt-0.5">
                        Batch <code id="quarantineBatch" class="mono">-</code> &bull;
                        Sisa stok: <strong id="quarantineStok">-</strong>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label for="quarantine_tindakan">Alasan Pengeluaran</label>
                    <select id="quarantine_tindakan" name="tindakan" class="input-field" required>
                        <option value="Dimusnahkan">Dimusnahkan</option>
                        <option value="Diretur ke Supplier">Diretur ke Supplier</option>
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label for="quarantine_catatan">Catatan Tambahan (Opsional)</label>
                    <input
                        type="text"
                        id="quarantine_catatan"
                        name="catatan"
                        class="input-field"
                        placeholder="Misal: Berita acara pemusnahan ED"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="quarantineModal">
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

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('quarantineForm');
            const barangEl = document.getElementById('quarantineBarang');
            const batchEl = document.getElementById('quarantineBatch');
            const stokEl = document.getElementById('quarantineStok');

            document.querySelectorAll('.js-quarantine-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!form) return;
                    form.action = btn.getAttribute('data-action') || '';
                    if (barangEl) barangEl.textContent = btn.getAttribute('data-barang') || '-';
                    if (batchEl) batchEl.textContent = btn.getAttribute('data-batch') || '-';
                    if (stokEl) stokEl.textContent = btn.getAttribute('data-stok') || '-';
                    window.openModal?.('quarantineModal');
                });
            });
        });
    </script>
@endpush
