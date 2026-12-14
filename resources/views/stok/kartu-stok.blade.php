@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        $satuanNama = $barang->satuanJual?->nama_satuan ?? 'unit';
        $stokAktif = $barang->activeStock();
        $status = $barang->stockStatus();
        $statusBadge = match ($status) {
            'Tersedia' => 'success',
            'Menipis' => 'warning',
            default => 'danger',
        };
    @endphp

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">
                    {{ $barang->nama_barang }}
                    <span class="mono text-[0.82rem] font-normal text-pharmacy-muted">({{ $barang->kode_barang }})</span>
                </div>
                <div class="panel-sub">
                    Stok Aktif: <strong>{{ $stokAktif }} {{ $satuanNama }}</strong> &bull;
                    Stok Minimum: <strong>{{ $barang->stok_minimum }} {{ $satuanNama }}</strong> &bull;
                    Status: <x-badge :variant="$statusBadge">{{ $status }}</x-badge>
                </div>
            </div>

            <a href="{{ route('stok.index') }}" class="btn btn-outline btn-sm shrink-0">
                &larr; Kembali ke Stok Batch
            </a>
        </div>

        <div class="px-5 py-3 border-b border-pharmacy-border bg-pharmacy-bg">
            <form method="GET" action="{{ route('stok.kartu', $barang) }}" class="flex flex-wrap items-center gap-2">
                <select name="jenis" class="input-field" style="min-height: 36px; width: 175px;" aria-label="Filter jenis mutasi">
                    <option value="">Semua Jenis Mutasi</option>
                    @foreach ($jenisOptions as $jenis)
                        <option value="{{ $jenis }}" @selected($jenisFilter === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>

                <input
                    type="date"
                    name="dari"
                    value="{{ $dari }}"
                    class="input-field"
                    style="min-height: 36px; width: 155px;"
                    aria-label="Tanggal mulai"
                />
                <span class="text-[0.8rem] text-pharmacy-muted">s.d.</span>
                <input
                    type="date"
                    name="sampai"
                    value="{{ $sampai }}"
                    class="input-field"
                    style="min-height: 36px; width: 155px;"
                    aria-label="Tanggal akhir"
                />

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

                @if ($jenisFilter !== '' || $dari !== '' || $sampai !== '')
                    <a href="{{ route('stok.kartu', $barang) }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>Tanggal (WIB)</th>
                        <th>Jenis Mutasi</th>
                        <th>Referensi</th>
                        <th>No. Batch</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        <th class="text-right">Saldo</th>
                        <th>Petugas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mutasi as $row)
                        @php
                            $jenisBadge = match ($row->jenis_mutasi) {
                                'Barang Masuk', 'Pembatalan', 'Retur Penjualan' => 'success',
                                'Opname' => 'info',
                                'Karantina ED', 'Retur Supplier' => 'danger',
                                default => 'secondary',
                            };
                        @endphp
                        <tr>
                            <td class="mono text-[0.78rem] text-pharmacy-text">
                                {{ $row->tanggal?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                            </td>
                            <td>
                                <x-badge :variant="$jenisBadge">{{ $row->jenis_mutasi }}</x-badge>
                            </td>
                            <td class="mono text-[0.78rem] text-pharmacy-text">{{ $row->no_referensi }}</td>
                            <td class="mono text-[0.78rem] text-pharmacy-muted">
                                {{ $row->batchBarang?->nomor_batch ?? '-' }}
                            </td>
                            <td class="text-right font-bold" style="color: var(--color-success);">
                                {{ $row->qty_masuk > 0 ? '+' . $row->qty_masuk : '—' }}
                            </td>
                            <td class="text-right font-bold" style="color: var(--color-danger);">
                                {{ $row->qty_keluar > 0 ? '-' . $row->qty_keluar : '—' }}
                            </td>
                            <td class="text-right font-extrabold text-pharmacy-text">{{ $row->stok_sesudah }}</td>
                            <td class="text-pharmacy-text">{{ $row->user?->nama_lengkap ?? '-' }}</td>
                            <td class="text-pharmacy-muted text-[0.78rem]">{{ $row->keterangan ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-8 text-pharmacy-muted">
                                Belum ada catatan mutasi kartu stok untuk barang ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
