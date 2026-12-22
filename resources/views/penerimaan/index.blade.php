@extends('layouts.app')

@section('title', $pageTitle ?? 'Barang Masuk & Faktur')
@section('page_title', $pageTitle ?? 'Barang Masuk & Faktur')
@section('page_subtitle', $pageSubtitle ?? 'Daftar penerimaan barang dan faktur dari supplier.')

@section('content')
    @php
        $hasFilter = request()->filled('search')
            || request()->filled('id_supplier')
            || request()->filled('tanggal_mulai')
            || request()->filled('tanggal_selesai');
    @endphp

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Riwayat Barang Masuk ({{ $penerimaan->total() }} transaksi)</div>
                <div class="panel-sub">Daftar penerimaan barang dari supplier beserta nomor faktur, jenis sumber, dan total tagihan.</div>
            </div>

            @if (auth()->user()->hasPermission('penerimaan:input'))
                <a href="{{ route('penerimaan.create') }}" class="btn btn-primary btn-sm shrink-0">
                    + Catat Barang Masuk
                </a>
            @endif
        </div>

        <div class="toolbar">
            <form method="GET" action="{{ route('penerimaan.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari nomor penerimaan, faktur, supplier..."
                    aria-label="Cari penerimaan"
                    class="input-field input-sm"
                    style="max-width: 260px;"
                />

                <select name="id_supplier" aria-label="Filter supplier" class="select-field input-sm" style="max-width: 205px;">
                    <option value="">Semua Supplier</option>
                    @foreach ($supplier as $item)
                        <option value="{{ $item->id_supplier }}" @selected((string) request('id_supplier') === (string) $item->id_supplier)>
                            {{ $item->nama_supplier }}
                        </option>
                    @endforeach
                </select>

                <input
                    type="date"
                    name="tanggal_mulai"
                    value="{{ request('tanggal_mulai') }}"
                    aria-label="Filter dari tanggal"
                    title="Dari tanggal"
                    class="input-field input-sm"
                    style="max-width: 155px;"
                />

                <input
                    type="date"
                    name="tanggal_selesai"
                    value="{{ request('tanggal_selesai') }}"
                    aria-label="Filter sampai tanggal"
                    title="Sampai tanggal"
                    class="input-field input-sm"
                    style="max-width: 155px;"
                />

                <button type="submit" class="btn btn-tint btn-sm">Cari</button>

                @if ($hasFilter)
                    <a href="{{ route('penerimaan.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>No. Penerimaan</th>
                        <th>No. Faktur</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Jenis Sumber</th>
                        <th class="text-right">Total</th>
                        <th>Petugas</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($penerimaan as $index => $item)
                        @php
                            $sumberVariant = match ($item->jenis_sumber) {
                                'Faktur Kredit' => 'info',
                                'COD' => 'success',
                                'Konsinyasi' => 'warning',
                                default => 'muted',
                            };
                        @endphp
                        <tr>
                            <td class="mono">{{ $penerimaan->firstItem() + $index }}</td>
                            <td class="mono"><strong>{{ $item->no_penerimaan }}</strong></td>
                            <td class="mono"><strong>{{ $item->no_faktur }}</strong></td>
                            <td class="whitespace-nowrap">{{ $item->tanggal?->format('d/m/Y') }}</td>
                            <td>{{ $item->supplier?->nama_supplier ?? '-' }}</td>
                            <td>
                                <x-badge :variant="$sumberVariant">{{ $item->jenis_sumber }}</x-badge>
                            </td>
                            <td class="text-right mono whitespace-nowrap">
                                <strong>Rp {{ number_format((float) $item->total_penerimaan, 0, ',', '.') }}</strong>
                            </td>
                            <td class="text-[0.8rem]">{{ $item->user?->name ?? '-' }}</td>
                            <td class="text-right whitespace-nowrap">
                                <a
                                    href="{{ route('penerimaan.show', $item->id_penerimaan) }}"
                                    class="btn btn-outline btn-xs"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <div>Belum ada data penerimaan barang yang sesuai filter.</div>
                                    @if ($hasFilter)
                                        <a href="{{ route('penerimaan.index') }}" class="btn btn-outline btn-xs">Reset Filter</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($penerimaan->hasPages())
            <div class="px-5 py-3 border-t" style="border-color: var(--color-border);">
                {{ $penerimaan->links() }}
            </div>
        @endif
    </div>
@endsection
