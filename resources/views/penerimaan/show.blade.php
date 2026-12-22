@extends('layouts.app')

@section('title', 'Detail Penerimaan '.$penerimaan->no_penerimaan)
@section('page_title', $pageTitle ?? 'Detail Penerimaan')
@section('page_subtitle', $pageSubtitle ?? 'Informasi transaksi dan rincian barang masuk.')

@section('content')
    @php
        $sumberVariant = match ($penerimaan->jenis_sumber) {
            'Faktur Kredit' => 'info',
            'COD' => 'success',
            'Konsinyasi' => 'warning',
            default => 'muted',
        };
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <a href="{{ route('penerimaan.index') }}" class="btn btn-outline btn-sm">
            <x-icon name="back" :size="14" />
            <span>Kembali ke Riwayat Barang Masuk</span>
        </a>

        <x-badge :variant="$sumberVariant">{{ $penerimaan->jenis_sumber }}</x-badge>
    </div>

    {{-- Informasi Header --}}
    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Informasi Penerimaan: <span class="mono">{{ $penerimaan->no_penerimaan }}</span></div>
                <div class="panel-sub">No. Faktur: <strong class="mono">{{ $penerimaan->no_faktur }}</strong></div>
            </div>
        </div>

        <div class="panel-body">
            <div class="grid-3 text-[0.84rem]">
                <div>
                    <div class="text-[0.74rem] text-pharmacy-muted">Nomor Penerimaan</div>
                    <strong class="mono">{{ $penerimaan->no_penerimaan }}</strong>
                </div>
                <div>
                    <div class="text-[0.74rem] text-pharmacy-muted">Nomor Faktur</div>
                    <strong class="mono">{{ $penerimaan->no_faktur }}</strong>
                </div>
                <div>
                    <div class="text-[0.74rem] text-pharmacy-muted">Tanggal Penerimaan</div>
                    <strong>{{ $penerimaan->tanggal?->format('d/m/Y') }}</strong>
                </div>
                <div>
                    <div class="text-[0.74rem] text-pharmacy-muted">Supplier</div>
                    <strong>{{ $penerimaan->supplier?->nama_supplier ?? '-' }}</strong>
                </div>
                <div>
                    <div class="text-[0.74rem] text-pharmacy-muted">Jenis Sumber</div>
                    <strong>{{ $penerimaan->jenis_sumber }}</strong>
                </div>
                <div>
                    <div class="text-[0.74rem] text-pharmacy-muted">Petugas</div>
                    <strong>{{ $penerimaan->user?->name ?? '-' }}</strong>
                </div>

                @if ($penerimaan->jenis_sumber === 'Faktur Kredit')
                    <div>
                        <div class="text-[0.74rem] text-pharmacy-muted">Tenor</div>
                        <strong class="mono">{{ $penerimaan->tenor }} hari</strong>
                    </div>
                    <div>
                        <div class="text-[0.74rem] text-pharmacy-muted">Jatuh Tempo</div>
                        <strong>{{ $penerimaan->tanggal_jatuh_tempo?->format('d/m/Y') ?? '-' }}</strong>
                    </div>
                    <div>
                        <div class="text-[0.74rem] text-pharmacy-muted">Tanggal Lunas</div>
                        <strong>{{ $penerimaan->tanggal_lunas?->format('d/m/Y') ?? 'Belum lunas' }}</strong>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Detail Barang --}}
    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Rincian Barang Diterima</div>
                <div class="panel-sub">Batch, tanggal kedaluwarsa, diskon, PPN, dan harga beli per satuan jual.</div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Batch</th>
                        <th>Kedaluwarsa</th>
                        <th class="text-right">Jumlah</th>
                        <th class="text-right">Harga Kemasan</th>
                        <th class="text-right">Harga / Satuan</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penerimaan->detailPenerimaan as $detail)
                        <tr>
                            <td>
                                <div class="font-bold text-pharmacy-text">{{ $detail->barang?->nama_barang ?? '-' }}</div>
                                <div class="text-[0.72rem] text-pharmacy-muted mono">
                                    {{ $detail->barang?->kode_barang ?? '-' }}
                                    &bull; Disc: {{ $detail->diskon_1 }}% + {{ $detail->diskon_2 }}%
                                    &bull; PPN: {{ $detail->ppn }}%
                                </div>
                            </td>
                            <td class="mono"><strong>{{ $detail->batchBarang?->nomor_batch ?? '-' }}</strong></td>
                            <td class="whitespace-nowrap">{{ $detail->batchBarang?->tanggal_kadaluarsa?->format('d/m/Y') ?? '-' }}</td>
                            <td class="text-right mono">
                                {{ number_format($detail->jumlah_kemasan, 0, ',', '.') }}
                                {{ $detail->barang?->satuanBeli?->nama_satuan ?? '' }}
                            </td>
                            <td class="text-right mono whitespace-nowrap">
                                Rp {{ number_format((float) $detail->harga_kemasan, 0, ',', '.') }}
                            </td>
                            <td class="text-right mono whitespace-nowrap">
                                <strong>Rp {{ number_format((float) $detail->harga_beli_satuan, 0, ',', '.') }}</strong>
                                <div class="text-[0.7rem] text-pharmacy-muted">/ {{ $detail->barang?->satuanJual?->nama_satuan ?? 'satuan' }}</div>
                            </td>
                            <td class="text-right mono whitespace-nowrap">
                                <strong>Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: var(--color-bg);">
                        <td colspan="6" class="text-right font-bold">Total Penerimaan</td>
                        <td class="text-right mono font-extrabold whitespace-nowrap" style="color: var(--color-primary-ink);">
                            Rp {{ number_format((float) $penerimaan->total_penerimaan, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr style="background: var(--color-bg);">
                        <td colspan="6" class="text-right text-pharmacy-muted">Total Retur</td>
                        <td class="text-right mono whitespace-nowrap">
                            Rp {{ number_format((float) $penerimaan->total_retur, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr style="background: var(--color-tint);">
                        <td colspan="6" class="text-right font-extrabold" style="color: var(--color-primary-ink);">Total Bersih</td>
                        <td class="text-right mono font-extrabold whitespace-nowrap" style="color: var(--color-primary-ink);">
                            Rp {{ number_format((float) $penerimaan->total_penerimaan - (float) $penerimaan->total_retur, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
