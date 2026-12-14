@extends('layouts.app')

@section('title', 'Stock Opname')

@php
    $formatRp = static function (float|int $amount): string {
        $rounded = (int) round($amount);
        $prefix = $rounded < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($rounded), 0, ',', '.');
    };

    $isDraft = $activeOpname !== null && $activeOpname->status === 'Draf';
    $previousSession = $summary['previous_session'] ?? null;
    $rows = $summary['rows'] ?? collect();
    $barangSummaries = $summary['barang_summaries'] ?? collect();
    $kurang = $summary['kurang'] ?? ['batch_count' => 0, 'barang_count' => 0, 'total_unit' => 0, 'total_nilai' => 0];
    $lebih = $summary['lebih'] ?? ['batch_count' => 0, 'barang_count' => 0, 'total_unit' => 0, 'total_nilai' => 0];
    $activeWithoutBatch = $summary['active_barang_without_batch'] ?? collect();
    $shouldOpenNewModal = (bool) session('open_new_opname_modal', false);
@endphp

@section('content')
    <div
        id="stockOpnameApp"
        class="flex flex-col gap-4"
        data-is-draft="{{ $isDraft ? '1' : '0' }}"
        data-open-new-modal="{{ $shouldOpenNewModal ? '1' : '0' }}"
    >
        @if ($activeOpname === null)
            <div class="card">
                <div class="panel-header">
                    <div>
                        <div class="panel-title">Stock Opname</div>
                        <div class="panel-sub">Belum ada sesi stock opname yang tercatat di sistem.</div>
                    </div>
                    @if ($canDraft)
                        <button type="button" class="btn btn-primary btn-sm" data-open-modal="newOpnameModal">
                            + Buat Sesi Opname Baru
                        </button>
                    @endif
                </div>
                <div class="panel-body">
                    <div class="empty-state">
                        <x-icon name="clipboard" :size="32" />
                        <div>Mulai sesi stock opname pertama untuk menyalin stok sistem saat ini ke lembar hitung fisik.</div>
                        @if ($canDraft)
                            <button type="button" class="btn btn-primary btn-sm" data-open-modal="newOpnameModal">
                                + Buat Sesi Opname Baru
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @else
            {{-- Pemilih Tampilan Tabel (Hanya 1 Tabel Aktif dalam Satu Waktu) --}}
            <div class="sub-tabs" role="tablist" aria-label="Pilih tampilan data stock opname">
                <button
                    type="button"
                    class="sub-tab active"
                    role="tab"
                    aria-selected="true"
                    data-opname-view="batch"
                >
                    <x-icon name="clipboard" :size="15" />
                    <span>Input &amp; Hitung per Batch</span>
                    <span class="badge badge-muted">{{ $rows->count() }}</span>
                </button>

                <button
                    type="button"
                    class="sub-tab"
                    role="tab"
                    aria-selected="false"
                    data-opname-view="selisih"
                >
                    <x-icon name="alert" :size="15" />
                    <span>Daftar Selisih</span>
                    <span id="viewTabSelisihCount" class="badge {{ $summary['discrepancy_batch_count'] > 0 ? 'badge-warning' : 'badge-muted' }}">
                        {{ $summary['discrepancy_batch_count'] }}
                    </span>
                </button>

                <button
                    type="button"
                    class="sub-tab"
                    role="tab"
                    aria-selected="false"
                    data-opname-view="rekap"
                >
                    <x-icon name="layers" :size="15" />
                    <span>Rekap per Barang</span>
                    <span class="badge badge-muted">{{ $barangSummaries->count() }}</span>
                </button>
            </div>

            {{-- Panel Utama Stock Opname --}}
            <div class="card">
                <div class="panel-header">
                    <div>
                        <div class="panel-title flex flex-wrap items-center gap-2">
                            <span>Stock Opname: {{ $activeOpname->label }}</span>
                            <span class="badge {{ $isDraft ? 'badge-warning' : 'badge-success' }}">
                                {{ $activeOpname->status }}
                            </span>
                            <span class="badge badge-secondary">{{ $activeOpname->cakupan }}</span>
                            @if ($activePeriodDisplay)
                                <span class="badge badge-muted">{{ $activePeriodDisplay }}</span>
                            @endif
                        </div>
                        <div class="panel-sub mt-0.5">
                            @if ($previousSession)
                                Pembanding otomatis dari <strong>{{ $previousSession->label }}</strong>.
                            @else
                                Belum ada sesi Final sebelumnya sebagai pembanding.
                            @endif

                            @if ($isDraft)
                                Draf terakhir oleh <strong>{{ $activeOpname->userDraf?->nama_lengkap ?? '-' }}</strong>.
                                @if ($canFinalize)
                                    Anda (Apoteker) dapat memeriksa hasil hitung dan menekan Validasi Final.
                                @else
                                    Anda (Staff) dapat mengisi stok fisik &amp; alasan selisih lalu simpan Draf. Validasi final dilakukan oleh Apoteker.
                                @endif
                            @else
                                Terkunci Final pada
                                <strong>{{ $activeOpname->tanggal_konfirmasi?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ?? '-' }} WIB</strong>
                                oleh <strong>{{ $activeOpname->userValidasi?->nama_lengkap ?? '-' }}</strong>.
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="GET" action="{{ route('opname.index') }}" class="inline-flex">
                            <label for="opnameSessionSelect" class="sr-only">Pilih periode stock opname</label>
                            <select
                                id="opnameSessionSelect"
                                name="opname"
                                class="select-field input-sm"
                                style="width: auto; min-width: 240px;"
                                onchange="this.form.submit()"
                            >
                                @foreach ($sessions as $session)
                                    <option
                                        value="{{ $session->id_stock_opname }}"
                                        @selected($session->id_stock_opname === $activeOpname->id_stock_opname)
                                    >
                                        {{ $session->label }} — {{ $session->cakupan }} ({{ $session->status }})
                                    </option>
                                @endforeach
                            </select>
                        </form>

                        @if ($canDraft)
                            <button type="button" class="btn btn-outline btn-sm" data-open-modal="newOpnameModal">
                                + Buat Sesi Opname Baru
                            </button>
                        @endif

                        <button type="button" id="printOpnameBtn" class="btn btn-outline btn-sm">
                            <x-icon name="print" :size="14" />
                            <span>Cetak Lembar Hitung</span>
                        </button>

                        <a
                            href="{{ route('opname.export', $activeOpname) }}"
                            class="btn btn-outline btn-sm"
                        >
                            <x-icon name="download" :size="14" />
                            <span>Ekspor Excel</span>
                        </a>
                    </div>
                </div>

                <div class="panel-body flex flex-col gap-4">
                    {{-- Info Banner Khusus Staff pada Sesi Draf --}}
                    @if ($isDraft && ! $canFinalize)
                        <div class="alert-banner alert-info">
                            <x-icon name="lock" :size="17" />
                            <div>
                                Simpan hasil hitung fisik sebagai draf untuk divalidasi oleh Apoteker sebelum stok disesuaikan.
                            </div>
                        </div>
                    @endif

                    {{-- Info Barang Aktif Tanpa Batch (Transparansi Skema Per-Batch) --}}
                    @if ($activeWithoutBatch->isNotEmpty())
                        <div class="alert-banner alert-warning">
                            <x-icon name="alert" :size="17" />
                            <div>
                                <strong>Catatan Cakupan:</strong>
                                Terdapat {{ $activeWithoutBatch->count() }} barang aktif yang belum memiliki data batch
                                ({{ $activeWithoutBatch->take(3)->pluck('nama_barang')->implode(', ') }}{{ $activeWithoutBatch->count() > 3 ? ', dll.' : '' }})
                                sehingga belum masuk daftar hitung per batch.
                            </div>
                        </div>
                    @endif

                    {{-- Banner Error Validasi Umum --}}
                    @if ($errors->has('opname'))
                        <div class="alert-banner alert-danger" role="alert">
                            <x-icon name="alert" :size="17" />
                            <div>{{ $errors->first('opname') }}</div>
                        </div>
                    @endif

                    {{-- 2 Banner Ringkasan Selisih Kurang & Lebih (#82) --}}
                    <div class="grid-2">
                        <div class="alert-banner alert-danger" style="justify-content: space-between; align-items: center;">
                            <div>
                                <strong>Selisih Kurang:</strong>
                                <span id="summaryKurangMeta">
                                    {{ $kurang['barang_count'] }} jenis barang ({{ $kurang['batch_count'] }} batch • {{ $kurang['total_unit'] }} unit)
                                </span>
                            </div>
                            <strong id="summaryKurangVal" class="mono">
                                {{ $kurang['total_nilai'] > 0 ? '-Rp '.number_format((int) round($kurang['total_nilai']), 0, ',', '.') : 'Rp 0' }}
                            </strong>
                        </div>

                        <div class="alert-banner alert-success" style="justify-content: space-between; align-items: center;">
                            <div>
                                <strong>Selisih Lebih:</strong>
                                <span id="summaryLebihMeta">
                                    {{ $lebih['barang_count'] }} jenis barang ({{ $lebih['batch_count'] }} batch • {{ $lebih['total_unit'] }} unit)
                                </span>
                            </div>
                            <strong id="summaryLebihVal" class="mono">
                                {{ $lebih['total_nilai'] > 0 ? '+Rp '.number_format((int) round($lebih['total_nilai']), 0, ',', '.') : 'Rp 0' }}
                            </strong>
                        </div>
                    </div>

                    {{-- VIEW 1: Input & Hitung per Batch --}}
                    <div data-opname-panel="batch" class="flex flex-col gap-3">
                        {{-- Toolbar Pencarian & Filter Daftar Batch (#82) --}}
                        <div
                            class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg border px-3 py-2.5"
                            style="background: var(--color-bg); border-color: var(--color-border);"
                        >
                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter status selisih">
                                <button type="button" class="sub-tab active" data-opname-filter="all">
                                    Semua (<span id="filterCountAll">{{ $rows->count() }}</span>)
                                </button>
                                <button type="button" class="sub-tab" data-opname-filter="discrepancy">
                                    Berselisih (<span id="filterCountDiscrepancy">{{ $summary['discrepancy_batch_count'] }}</span>)
                                </button>
                                <button type="button" class="sub-tab" data-opname-filter="kurang">
                                    Kurang (<span id="filterCountKurang">{{ $kurang['batch_count'] }}</span>)
                                </button>
                                <button type="button" class="sub-tab" data-opname-filter="lebih">
                                    Lebih (<span id="filterCountLebih">{{ $lebih['batch_count'] }}</span>)
                                </button>
                                <button type="button" class="sub-tab" data-opname-filter="sesuai">
                                    Sesuai (<span id="filterCountSesuai">{{ $summary['sesuai_count'] }}</span>)
                                </button>
                            </div>

                            <div style="min-width: 220px; max-width: 300px; width: 100%;">
                                <label for="opnameSearchInput" class="sr-only">Cari nama obat, kode, atau nomor batch</label>
                                <input
                                    type="search"
                                    id="opnameSearchInput"
                                    class="input-field input-sm"
                                    placeholder="Cari nama obat, kode, atau batch..."
                                />
                            </div>
                        </div>

                        {{-- Form Input & Tabel Stock Opname per Batch --}}
                        <form
                            id="opnameDraftForm"
                            method="POST"
                            action="{{ route('opname.draft.save', $activeOpname) }}"
                            data-draft-action="{{ route('opname.draft.save', $activeOpname) }}"
                            data-confirm-action="{{ route('opname.confirm', $activeOpname) }}"
                        >
                            @csrf
                            <input type="hidden" name="_method" id="opnameFormMethod" value="PUT" />

                            <div class="table-wrap">
                                <table class="table-apm">
                                    <thead>
                                        <tr>
                                            <th>Obat / Barang &amp; Batch</th>
                                            <th class="text-right">Opname Periode Lalu</th>
                                            <th class="text-right">Stok Sistem</th>
                                            <th class="text-right">Stok Fisik</th>
                                            <th class="text-right">Selisih</th>
                                            <th class="text-right">Nilai Selisih</th>
                                            <th>Alasan Selisih (Wajib bila ≠ 0)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="opnameTableBody">
                                        @forelse ($rows as $row)
                                            @php
                                                $detailId = $row['id_detail_opname'];
                                                $oldPhys = old("items.{$detailId}.stok_fisik", $row['stok_fisik']);
                                                $oldReason = old("items.{$detailId}.alasan", $row['alasan']);
                                                $currentPhys = is_numeric($oldPhys) ? (int) $oldPhys : (int) $row['stok_fisik'];
                                                $currentDiff = $currentPhys - (int) $row['stok_sistem'];
                                                $currentVal = $currentDiff * (float) $row['harga_beli_snapshot'];
                                                $currentStatus = $currentDiff < 0 ? 'kurang' : ($currentDiff > 0 ? 'lebih' : 'sesuai');
                                                $currentMissingReason = $currentDiff !== 0 && trim((string) $oldReason) === '';
                                                $reasonError = $errors->first("items.{$detailId}.alasan");
                                                $physError = $errors->first("items.{$detailId}.stok_fisik");
                                            @endphp
                                            <tr
                                                data-opname-row
                                                data-detail-id="{{ $detailId }}"
                                                data-barang-id="{{ $row['id_barang'] }}"
                                                data-barang-code="{{ $row['kode_barang'] }}"
                                                data-barang-name="{{ $row['nama_barang'] }}"
                                                data-batch-no="{{ $row['nomor_batch'] }}"
                                                data-ed-label="{{ $row['ed_label'] }}"
                                                data-satuan="{{ $row['satuan_jual'] }}"
                                                data-sys-stock="{{ $row['stok_sistem'] }}"
                                                data-initial-phys="{{ $currentPhys }}"
                                                data-initial-diff="{{ $currentDiff }}"
                                                data-initial-reason="{{ $oldReason }}"
                                                data-buy-price="{{ $row['harga_beli_snapshot'] }}"
                                                data-status="{{ $currentStatus }}"
                                                data-search="{{ mb_strtolower($row['kode_barang'].' '.$row['nama_barang'].' '.$row['nomor_batch']) }}"
                                            >
                                                <td>
                                                    <div class="font-bold text-pharmacy-text">{{ $row['nama_barang'] }}</div>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[0.72rem] text-pharmacy-muted">
                                                        <span class="mono font-semibold">{{ $row['kode_barang'] }}</span>
                                                        <span>•</span>
                                                        <span class="mono">Batch <strong>{{ $row['nomor_batch'] }}</strong></span>
                                                        <span>•</span>
                                                        <span>ED {{ $row['ed_label'] }}</span>
                                                        <span>•</span>
                                                        <span class="mono">Beli: {{ $formatRp($row['harga_beli_snapshot']) }}/{{ $row['satuan_jual'] }}</span>

                                                        @if ($row['status_karantina'])
                                                            <span class="badge badge-danger" style="font-size: 0.66rem; padding: 0.1rem 0.45rem;">Karantina</span>
                                                        @elseif ($row['is_expired'])
                                                            <span class="badge badge-danger" style="font-size: 0.66rem; padding: 0.1rem 0.45rem;">ED</span>
                                                        @elseif ($row['is_near_ed'])
                                                            <span class="badge badge-warning" style="font-size: 0.66rem; padding: 0.1rem 0.45rem;">Near-ED</span>
                                                        @endif
                                                    </div>
                                                </td>

                                                <td class="text-right mono">
                                                    @if ($row['prev_stok_fisik'] !== null)
                                                        <span class="font-semibold">{{ $row['prev_stok_fisik'] }}</span>
                                                        @if ($row['delta_dari_lalu'] !== null && $row['delta_dari_lalu'] !== 0)
                                                            <div class="text-[0.69rem] text-pharmacy-muted">
                                                                {{ $row['delta_dari_lalu'] > 0 ? '+'.$row['delta_dari_lalu'] : $row['delta_dari_lalu'] }} vs lalu
                                                            </div>
                                                        @endif
                                                    @else
                                                        <span class="text-pharmacy-muted">-</span>
                                                        <div class="text-[0.68rem] text-pharmacy-muted">Batch baru</div>
                                                    @endif
                                                </td>

                                                <td class="text-right mono">
                                                    <strong>{{ $row['stok_sistem'] }}</strong>
                                                    <div class="text-[0.68rem] text-pharmacy-muted">{{ $row['satuan_jual'] }}</div>
                                                </td>

                                                <td class="text-right">
                                                    @if ($isDraft && $canDraft)
                                                        <input
                                                            type="number"
                                                            min="0"
                                                            step="1"
                                                            name="items[{{ $detailId }}][stok_fisik]"
                                                            value="{{ $currentPhys }}"
                                                            aria-label="Stok fisik {{ $row['nama_barang'] }} batch {{ $row['nomor_batch'] }}"
                                                            class="input-field input-sm mono text-right"
                                                            style="width: 82px; margin-left: auto;"
                                                            data-opname-phys
                                                            required
                                                        />
                                                        @if ($physError)
                                                            <div class="form-error mt-1">{{ $physError }}</div>
                                                        @endif
                                                    @else
                                                        <strong class="mono">{{ $row['stok_fisik'] }}</strong>
                                                    @endif
                                                </td>

                                                <td
                                                    class="text-right mono font-extrabold"
                                                    data-opname-diff
                                                    style="color: {{ $currentDiff < 0 ? 'var(--color-danger)' : ($currentDiff > 0 ? 'var(--color-success)' : 'var(--color-text-muted)') }};"
                                                >
                                                    {{ $currentDiff > 0 ? '+'.$currentDiff : $currentDiff }}
                                                </td>

                                                <td class="text-right mono" data-opname-val>
                                                    @if ($currentDiff === 0)
                                                        <span class="text-pharmacy-muted">-</span>
                                                    @else
                                                        <span style="color: {{ $currentDiff < 0 ? 'var(--color-danger)' : 'var(--color-success)' }}; font-weight: 700;">
                                                            {{ $currentVal > 0 ? '+'.$formatRp($currentVal) : $formatRp($currentVal) }}
                                                        </span>
                                                    @endif
                                                </td>

                                                <td style="min-width: 230px;">
                                                    @if ($isDraft && $canDraft)
                                                        <input
                                                            type="text"
                                                            name="items[{{ $detailId }}][alasan]"
                                                            value="{{ $oldReason }}"
                                                            aria-label="Alasan selisih {{ $row['nama_barang'] }} batch {{ $row['nomor_batch'] }}"
                                                            placeholder="{{ $currentDiff !== 0 ? 'Wajib isi alasan selisih...' : 'Tidak berselisih' }}"
                                                            class="input-field input-sm"
                                                            data-opname-reason
                                                            style="{{ ($currentMissingReason || $reasonError) ? 'border-color: var(--color-danger); background-color: #FFFBFB;' : '' }}"
                                                        />
                                                        @if ($reasonError)
                                                            <div class="form-error mt-1">{{ $reasonError }}</div>
                                                        @endif
                                                    @else
                                                        <span class="text-[0.81rem]">{{ $row['alasan'] !== '' ? $row['alasan'] : '-' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7">
                                                    <div class="empty-state">Tidak ada item pada sesi stock opname ini.</div>
                                                </td>
                                            </tr>
                                        @endforelse

                                        <tr id="opnameEmptyFilterRow" hidden>
                                            <td colspan="7">
                                                <div class="empty-state">
                                                    Tidak ada baris batch yang cocok dengan filter atau pencarian saat ini.
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            @if ($isDraft && $canDraft)
                                <div
                                    class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t pt-4"
                                    style="border-color: var(--color-border);"
                                >
                                    <div class="flex flex-wrap items-center gap-2 text-[0.78rem]">
                                        <span id="opnameDirtyBadge" class="badge badge-info" hidden>
                                            Perubahan belum disimpan
                                        </span>
                                        <span
                                            id="opnameMissingReasonBadge"
                                            class="badge badge-danger"
                                            @if ($summary['missing_reason_count'] === 0) hidden @endif
                                        >
                                            <span id="opnameMissingReasonCount">{{ $summary['missing_reason_count'] }}</span>
                                            baris berselisih belum memiliki alasan
                                        </span>
                                        <span class="text-pharmacy-muted">
                                            Neto selisih:
                                            <strong id="summaryNetVal" class="mono">
                                                {{ $summary['net_nilai'] > 0 ? '+'.$formatRp($summary['net_nilai']) : $formatRp($summary['net_nilai']) }}
                                            </strong>
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit" id="saveOpnameDraftBtn" class="btn btn-outline">
                                            Simpan Draf
                                        </button>

                                        @if ($canFinalize)
                                            <button type="button" id="openConfirmOpnameBtn" class="btn btn-primary">
                                                <x-icon name="check" :size="15" />
                                                <span>Validasi Final &amp; Sesuaikan Stok</span>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="btn btn-primary"
                                                disabled
                                                title="Validasi final dilakukan oleh Apoteker"
                                            >
                                                <x-icon name="lock" :size="15" />
                                                <span>Menunggu Validasi Apoteker</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </form>
                    </div>

                    {{-- VIEW 2: Daftar Selisih Kurang / Lebih (#82) --}}
                    <div data-opname-panel="selisih" class="flex flex-col gap-3" hidden>
                        <div
                            class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg border px-3 py-2.5"
                            style="background: var(--color-bg); border-color: var(--color-border);"
                        >
                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter jenis selisih">
                                <button type="button" class="sub-tab active" data-selisih-filter="all">
                                    Semua Selisih (<span id="selisihTabAllCount">{{ $summary['discrepancy_batch_count'] }}</span>)
                                </button>
                                <button type="button" class="sub-tab" data-selisih-filter="kurang">
                                    Selisih Kurang (<span id="selisihTabKurangCount">{{ $kurang['batch_count'] }}</span>)
                                </button>
                                <button type="button" class="sub-tab" data-selisih-filter="lebih">
                                    Selisih Lebih (<span id="selisihTabLebihCount">{{ $lebih['batch_count'] }}</span>)
                                </button>
                            </div>

                            <div class="flex items-center gap-2 text-[0.78rem]">
                                <span class="text-pharmacy-muted">Neto:</span>
                                <strong id="selisihTabNetVal" class="mono">
                                    {{ $summary['net_nilai'] > 0 ? '+'.$formatRp($summary['net_nilai']) : $formatRp($summary['net_nilai']) }}
                                </strong>
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table class="table-apm">
                                <thead>
                                    <tr>
                                        <th>Obat / Barang &amp; Batch</th>
                                        <th>Jenis Selisih</th>
                                        <th class="text-right">Stok Sistem</th>
                                        <th class="text-right">Stok Fisik</th>
                                        <th class="text-right">Selisih</th>
                                        <th class="text-right">Nilai Selisih (Rp)</th>
                                        <th>Alasan Selisih</th>
                                        @if ($isDraft && $canDraft)
                                            <th class="text-right">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody id="opnameSelisihTableBody">
                                    @php
                                        $initialDiscrepancies = $rows->filter(fn (array $r): bool => $r['selisih'] !== 0);
                                    @endphp
                                    @forelse ($initialDiscrepancies as $row)
                                        <tr>
                                            <td>
                                                <div class="font-bold">{{ $row['nama_barang'] }}</div>
                                                <div class="text-[0.72rem] text-pharmacy-muted mono">{{ $row['kode_barang'] }} • Batch {{ $row['nomor_batch'] }} • ED {{ $row['ed_label'] }}</div>
                                            </td>
                                            <td>
                                                <span class="badge {{ $row['selisih'] < 0 ? 'badge-danger' : 'badge-success' }}">
                                                    {{ $row['selisih'] < 0 ? 'Kurang' : 'Lebih' }}
                                                </span>
                                            </td>
                                            <td class="text-right mono">{{ $row['stok_sistem'] }}</td>
                                            <td class="text-right mono"><strong>{{ $row['stok_fisik'] }}</strong></td>
                                            <td class="text-right mono font-extrabold" style="color: {{ $row['selisih'] < 0 ? 'var(--color-danger)' : 'var(--color-success)' }};">
                                                {{ $row['selisih'] > 0 ? '+'.$row['selisih'] : $row['selisih'] }}
                                            </td>
                                            <td class="text-right mono font-bold" style="color: {{ $row['selisih'] < 0 ? 'var(--color-danger)' : 'var(--color-success)' }};">
                                                {{ $row['nilai_selisih'] > 0 ? '+'.$formatRp($row['nilai_selisih']) : $formatRp($row['nilai_selisih']) }}
                                            </td>
                                            <td>
                                                @if ($row['alasan'] !== '')
                                                    <span>{{ $row['alasan'] }}</span>
                                                @else
                                                    <span class="badge badge-danger">Alasan belum diisi</span>
                                                @endif
                                            </td>
                                            @if ($isDraft && $canDraft)
                                                <td class="text-right">
                                                    <button type="button" class="btn btn-outline btn-xs" data-jump-detail="{{ $row['id_detail_opname'] }}">
                                                        Ubah
                                                    </button>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ ($isDraft && $canDraft) ? 8 : 7 }}">
                                                <div class="empty-state">Tidak ada selisih kurang maupun lebih pada sesi ini.</div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- VIEW 3: Rekap Agregat per Barang (#81 & #85) --}}
                    <div data-opname-panel="rekap" class="flex flex-col gap-3" hidden>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-[0.8rem] text-pharmacy-muted">
                                Agregasi seluruh batch per obat pada sesi <strong>{{ $activeOpname->label }}</strong> (otomatis mengikuti perubahan input Anda).
                            </div>
                            <div class="flex items-center gap-2 text-[0.78rem]">
                                <span id="rekapNetUnitBadge" class="badge badge-muted">
                                    Selisih Neto: {{ $summary['net_unit'] > 0 ? '+'.$summary['net_unit'] : $summary['net_unit'] }} unit
                                </span>
                                <span
                                    id="rekapNetValBadge"
                                    class="badge {{ $summary['net_nilai'] < 0 ? 'badge-danger' : ($summary['net_nilai'] > 0 ? 'badge-success' : 'badge-secondary') }}"
                                >
                                    {{ $summary['net_nilai'] > 0 ? '+'.$formatRp($summary['net_nilai']) : $formatRp($summary['net_nilai']) }}
                                </span>
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table class="table-apm">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Barang</th>
                                        <th class="text-center">Jml Batch</th>
                                        <th class="text-right">Opname Lalu</th>
                                        <th class="text-right">Stok Sistem</th>
                                        <th class="text-right">Stok Fisik</th>
                                        <th class="text-right">Selisih Total</th>
                                        <th class="text-right">Nilai Selisih (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($barangSummaries as $item)
                                        <tr data-rekap-barang-id="{{ $item['id_barang'] }}">
                                            <td class="mono font-bold">{{ $item['kode_barang'] }}</td>
                                            <td>
                                                <div class="font-bold">{{ $item['nama_barang'] }}</div>
                                                <div class="text-[0.72rem] text-pharmacy-muted">{{ $item['jenis_barang'] }} • {{ $item['satuan_jual'] }}</div>
                                            </td>
                                            <td class="text-center mono">{{ $item['batch_count'] }}</td>
                                            <td class="text-right mono">
                                                {{ $item['prev_stok_fisik'] !== null ? $item['prev_stok_fisik'] : '-' }}
                                            </td>
                                            <td class="text-right mono" data-rekap-sys>{{ $item['stok_sistem'] }}</td>
                                            <td class="text-right mono"><strong data-rekap-phys>{{ $item['stok_fisik'] }}</strong></td>
                                            <td
                                                class="text-right mono font-extrabold"
                                                data-rekap-diff
                                                style="color: {{ $item['selisih'] < 0 ? 'var(--color-danger)' : ($item['selisih'] > 0 ? 'var(--color-success)' : 'var(--color-text-muted)') }};"
                                            >
                                                {{ $item['selisih'] > 0 ? '+'.$item['selisih'] : $item['selisih'] }}
                                            </td>
                                            <td class="text-right mono" data-rekap-val>
                                                @if ($item['selisih'] === 0)
                                                    <span class="text-pharmacy-muted">-</span>
                                                @else
                                                    <strong style="color: {{ $item['selisih'] < 0 ? 'var(--color-danger)' : 'var(--color-success)' }};">
                                                        {{ $item['nilai_selisih'] > 0 ? '+'.$formatRp($item['nilai_selisih']) : $formatRp($item['nilai_selisih']) }}
                                                    </strong>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Template Cetak Lembar Hitung (Hidden, dipicu via window.printContent) --}}
            <template id="opnamePrintTemplate">
                <div>
                    <h3 style="margin-bottom: 4px;">APOTEK PALEM MARA — LEMBAR HITUNG STOCK OPNAME</h3>
                    <p style="margin-bottom: 10px; font-size: 11px;">
                        Periode: <strong>{{ $activeOpname->label }}</strong> ({{ $activePeriodDisplay ?? $activeOpname->periode }})
                        | Cakupan: <strong>{{ $activeOpname->cakupan }}</strong>
                        | Status: <strong>{{ $activeOpname->status }}</strong>
                        | Dicetak: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB
                        oleh {{ auth()->user()?->nama_lengkap }}
                    </p>
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Obat</th>
                                <th>No. Batch</th>
                                <th>ED</th>
                                <th>Satuan</th>
                                <th>Opname Lalu</th>
                                <th>Stok Sistem</th>
                                <th>{{ $isDraft ? 'Hasil Hitung Fisik' : 'Stok Fisik' }}</th>
                                <th>{{ $isDraft ? 'Keterangan / Alasan' : 'Selisih & Alasan' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>{{ $row['kode_barang'] }}</td>
                                    <td>{{ $row['nama_barang'] }}</td>
                                    <td>{{ $row['nomor_batch'] }}</td>
                                    <td>{{ $row['ed_label'] }}</td>
                                    <td>{{ $row['satuan_jual'] }}</td>
                                    <td style="text-align: right;">{{ $row['prev_stok_fisik'] !== null ? $row['prev_stok_fisik'] : '-' }}</td>
                                    <td style="text-align: right;">{{ $row['stok_sistem'] }}</td>
                                    <td style="text-align: right;">{{ $isDraft ? '' : $row['stok_fisik'] }}</td>
                                    <td>
                                        @if ($isDraft)
                                            {{ $row['status_karantina'] ? 'Batch Karantina' : '' }}
                                        @else
                                            {{ $row['selisih'] !== 0 ? ($row['selisih'] > 0 ? '+'.$row['selisih'] : $row['selisih']).' — '.$row['alasan'] : 'Sesuai' }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </template>
        @endif
    </div>

    {{-- Modal: Buat Sesi Stock Opname Baru (Rentang Waktu Fleksibel, #79) --}}
    @if ($canDraft)
        <x-modal id="newOpnameModal" title="Buat Sesi Stock Opname Baru">
            <form method="POST" action="{{ route('opname.store') }}" class="flex flex-col gap-3.5">
                @csrf

                <div class="grid-2">
                    <div class="form-group">
                        <label for="newOpnameStartDate">Tanggal Mulai</label>
                        <input
                            type="date"
                            id="newOpnameStartDate"
                            name="tanggal_mulai"
                            class="input-field mono"
                            value="{{ old('tanggal_mulai', $suggestedStartDate) }}"
                            required
                        />
                        @error('tanggal_mulai')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="newOpnameEndDate">Tanggal Selesai</label>
                        <input
                            type="date"
                            id="newOpnameEndDate"
                            name="tanggal_selesai"
                            class="input-field mono"
                            value="{{ old('tanggal_selesai', $suggestedEndDate) }}"
                            required
                        />
                        @error('tanggal_selesai')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <span class="text-[0.75rem] font-bold text-pharmacy-muted">Pintas Durasi (Opsional)</span>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Pintas durasi rentang opname">
                        <button type="button" class="btn btn-outline btn-xs" data-opname-range-months="1">1 Bulan</button>
                        <button type="button" class="btn btn-outline btn-xs" data-opname-range-months="3">3 Bulan</button>
                        <button type="button" class="btn btn-outline btn-xs" data-opname-range-months="6">6 Bulan</button>
                        <button type="button" class="btn btn-outline btn-xs" data-opname-range-months="12">1 Tahun</button>
                    </div>
                    <span class="form-hint">Anda tetap bebas menentukan tanggal mulai dan tanggal selesai secara manual.</span>
                </div>

                <div class="form-group">
                    <label for="newOpnameLabel">Label Periode</label>
                    <input
                        type="text"
                        id="newOpnameLabel"
                        name="label"
                        class="input-field"
                        maxlength="100"
                        value="{{ old('label', \App\Services\StockOpname\CreateStockOpnameService::buildPeriodMetaFromRange($suggestedStartDate, $suggestedEndDate)['label']) }}"
                    />
                    <span class="form-hint">Otomatis terisi sesuai rentang tanggal (dapat disesuaikan bila perlu).</span>
                    @error('periode')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="newOpnameScope">Cakupan Obat</label>
                    <select id="newOpnameScope" name="cakupan" class="select-field" required>
                        @foreach ($cakupanOptions as $option)
                            <option value="{{ $option }}" @selected(old('cakupan', 'Semua Barang') === $option)>
                                @if ($option === 'Semua Barang')
                                    Semua Barang Aktif (Opname Penuh)
                                @else
                                    Parsial: Khusus {{ $option }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('cakupan')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="alert-banner alert-info" style="font-size: 0.78rem;">
                    <x-icon name="clipboard" :size="16" />
                    <div>
                        Sistem akan menyalin otomatis <strong>stok sistem</strong> dan <strong>harga beli</strong> terkini
                        dari seluruh batch barang aktif sesuai cakupan sebagai snapshot awal draf.
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="newOpnameModal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Buat Sesi Draf</button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- Modal: Konfirmasi Validasi Final (Khusus Apoteker, #83 & #84) --}}
    @if ($isDraft && $canFinalize && $activeOpname !== null)
        <x-modal id="confirmOpnameModal" title="Konfirmasi Validasi Final Stock Opname">
            <div class="flex flex-col gap-3.5">
                <div class="alert-banner alert-warning">
                    <x-icon name="alert" :size="18" />
                    <div>
                        Setelah divalidasi <strong>Final</strong>, sesi <strong>{{ $activeOpname->label }}</strong>
                        akan dikunci permanen. Stok batch yang berselisih akan disesuaikan secara otomatis (delta),
                        serta dicatat pada <strong>Kartu Stok</strong> dan <strong>Riwayat Perubahan (Audit Log)</strong>.
                    </div>
                </div>

                <div
                    class="flex flex-col gap-1.5 rounded-lg border p-3 text-[0.83rem]"
                    style="background: var(--color-bg); border-color: var(--color-border);"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-pharmacy-muted">Total Selisih Kurang</span>
                        <strong id="modalKurangSummary" class="mono" style="color: var(--color-danger);">-</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-pharmacy-muted">Total Selisih Lebih</span>
                        <strong id="modalLebihSummary" class="mono" style="color: var(--color-success);">-</strong>
                    </div>
                    <div class="flex items-center justify-between border-t pt-1.5" style="border-color: var(--color-border);">
                        <span class="font-bold">Selisih Nilai Neto</span>
                        <strong id="modalNetSummary" class="mono">-</strong>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="confirmOpnameModal">Batal</button>
                    <button type="button" id="submitConfirmOpnameBtn" class="btn btn-primary btn-sm">
                        <x-icon name="check" :size="15" />
                        <span>Ya, Validasi Final &amp; Sesuaikan Stok</span>
                    </button>
                </div>
            </div>
        </x-modal>
    @endif
@endsection
