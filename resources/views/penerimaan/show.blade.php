@extends('layouts.app')

@section('title', 'Detail Penerimaan')
@section('page_title', 'Detail Penerimaan')
@section('page_subtitle', 'Informasi transaksi dan rincian barang masuk.')

@section('content')
    <div class="space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-[#173D2D]">
                    {{ $penerimaan->no_penerimaan }}
                </h2>
                <p class="text-sm text-[#718078]">
                    Faktur: {{ $penerimaan->no_faktur }}
                </p>
            </div>

            <a href="{{ route('penerimaan.index') }}"
               class="btn btn-secondary">
                Kembali
            </a>
        </div>

        {{-- Informasi header --}}
        <div class="rounded-xl border border-[#E2EAE5] bg-white p-5">
            <h3 class="mb-4 font-bold text-[#173D2D]">
                Informasi Penerimaan
            </h3>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs text-[#849188]">Nomor Penerimaan</p>
                    <p class="font-semibold">{{ $penerimaan->no_penerimaan }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#849188]">Nomor Faktur</p>
                    <p class="font-semibold">{{ $penerimaan->no_faktur }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#849188]">Tanggal Penerimaan</p>
                    <p class="font-semibold">
                        {{ $penerimaan->tanggal?->format('d/m/Y') }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-[#849188]">Supplier</p>
                    <p class="font-semibold">
                        {{ $penerimaan->supplier?->nama_supplier ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-[#849188]">Jenis Sumber</p>
                    <p class="font-semibold">{{ $penerimaan->jenis_sumber }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#849188]">Petugas</p>
                    <p class="font-semibold">
                        {{ $penerimaan->user?->name ?? '-' }}
                    </p>
                </div>

                @if ($penerimaan->jenis_sumber === 'Faktur Kredit')
                    <div>
                        <p class="text-xs text-[#849188]">Tenor</p>
                        <p class="font-semibold">{{ $penerimaan->tenor }} hari</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#849188]">Jatuh Tempo</p>
                        <p class="font-semibold">
                            {{ $penerimaan->tanggal_jatuh_tempo?->format('d/m/Y') ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-[#849188]">Tanggal Lunas</p>
                        <p class="font-semibold">
                            {{ $penerimaan->tanggal_lunas?->format('d/m/Y') ?? 'Belum lunas' }}
                        </p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Detail barang --}}
        <div class="overflow-hidden rounded-xl border border-[#E2EAE5] bg-white">
            <div class="border-b border-[#E8EEE9] p-5">
                <h3 class="font-bold text-[#173D2D]">
                    Rincian Barang Diterima
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-[#F3F7F4] text-left text-[#53665B]">
                        <tr>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Batch</th>
                            <th class="px-4 py-3">Kedaluwarsa</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                            <th class="px-4 py-3 text-right">Harga Kemasan</th>
                            <th class="px-4 py-3 text-right">Harga/Satuan</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#EDF1EE]">
                        @foreach ($penerimaan->detailPenerimaan as $detail)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold">
                                        {{ $detail->barang?->nama_barang ?? '-' }}
                                    </p>
                                    <p class="text-xs text-[#849188]">
                                        {{ $detail->barang?->kode_barang ?? '-' }}
                                    </p>
                                </td>

                                <td class="px-4 py-3">
                                    {{ $detail->batchBarang?->nomor_batch ?? '-' }}
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $detail->batchBarang?->tanggal_kadaluarsa?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td class="px-4 py-3 text-right">
                                    {{ number_format($detail->jumlah_kemasan, 0, ',', '.') }}
                                    {{ $detail->barang?->satuanBeli?->nama_satuan ?? '' }}
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    Rp {{ number_format((float) $detail->harga_kemasan, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    Rp {{ number_format((float) $detail->harga_beli_satuan, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">
                                    Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>

                            <tr class="bg-[#FAFCFA]">
                                <td colspan="7" class="px-4 py-2 text-xs text-[#718078]">
                                    Diskon I: {{ $detail->diskon_1 }}%
                                    &nbsp; | &nbsp;
                                    Diskon II: {{ $detail->diskon_2 }}%
                                    &nbsp; | &nbsp;
                                    PPN: {{ $detail->ppn }}%
                                    &nbsp; | &nbsp;
                                    Satuan jual:
                                    {{ $detail->barang?->satuanJual?->nama_satuan ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot class="bg-[#F3F7F4]">
                        <tr>
                            <td colspan="6" class="px-4 py-4 text-right font-bold">
                                Total Penerimaan
                            </td>
                            <td class="px-4 py-4 text-right font-bold text-[#176B43] whitespace-nowrap">
                                Rp {{ number_format((float) $penerimaan->total_penerimaan, 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" class="px-4 py-2 text-right">
                                Total Retur
                            </td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                Rp {{ number_format((float) $penerimaan->total_retur, 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-bold">
                                Total Bersih
                            </td>
                            <td class="px-4 py-3 text-right font-bold whitespace-nowrap">
                                Rp {{ number_format((float) $penerimaan->total_penerimaan - (float) $penerimaan->total_retur, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection