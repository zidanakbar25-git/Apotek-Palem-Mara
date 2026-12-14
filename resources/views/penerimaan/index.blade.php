@extends('layouts.app')

@section('title', 'Penerimaan Barang')
@section('page_title', 'Penerimaan Barang')
@section('page_subtitle', 'Daftar penerimaan barang dan faktur dari supplier.')

@section('content')
    <div class="space-y-5">

        @if (session('success'))
            <x-alert variant="success">{{ session('success') }}</x-alert>
        @endif

        
        {{-- Header Riwayat Penerimaan --}}
        <div style="
            background-color: #F1F7F2;
            border: 1px solid #E0EBE2;
            border-radius: 12px;
            padding: 20px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        ">
            <div>
                <h2 style="
                    font-size: 20px;
                    font-weight: 700;
                    color: #173D2D;
                    margin: 0 0 5px 0;
                ">
                    Riwayat Penerimaan
                </h2>

                <p style="
                    font-size: 14px;
                    color: #718078;
                    margin: 0;
                ">
                    Total {{ $penerimaan->total() }} transaksi penerimaan.
                </p>
            </div>

            @if (auth()->user()->hasPermission('penerimaan:input'))
                <a href="{{ route('penerimaan.create') }}"
                style="
                    background-color: #16834A;
                    color: #FFFFFF;
                    padding: 11px 18px;
                    border-radius: 8px;
                    font-size: 14px;
                    font-weight: 600;
                    text-decoration: none;
                    display: inline-block;
                ">
                    + Penerimaan Baru
                </a>
            @endif
        </div>


        {{-- Filter --}}
        <div class="rounded-xl border border-[#E2EAE5] bg-white p-4">
            <form method="GET"
                  action="{{ route('penerimaan.index') }}"
                  class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-5">

                <div class="lg:col-span-2">
                    <label class="mb-1 block text-sm font-semibold">
                        Cari penerimaan
                    </label>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Nomor penerimaan, faktur, supplier..."
                           class="form-input w-full">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Supplier
                    </label>
                    <select name="id_supplier" class="form-select w-full">
                        <option value="">Semua supplier</option>
                        @foreach ($supplier as $item)
                            <option value="{{ $item->id_supplier }}"
                                @selected(request('id_supplier') == $item->id_supplier)>
                                {{ $item->nama_supplier }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Dari tanggal
                    </label>
                    <input type="date"
                           name="tanggal_mulai"
                           value="{{ request('tanggal_mulai') }}"
                           class="form-input w-full">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">
                        Sampai tanggal
                    </label>
                    <input type="date"
                           name="tanggal_selesai"
                           value="{{ request('tanggal_selesai') }}"
                           class="form-input w-full">
                </div>

                <div class="flex items-end gap-2 lg:col-span-5">
                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>

                    <a href="{{ route('penerimaan.index') }}"
                       class="btn btn-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Tabel --}}
        <div class="overflow-hidden rounded-xl border border-[#E2EAE5] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-[#F3F7F4] text-left text-[#53665B]">
                        <tr>
                            <th class="px-4 py-3">No.</th>
                            <th class="px-4 py-3">No. Penerimaan</th>
                            <th class="px-4 py-3">No. Faktur</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Jenis Sumber</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3">Petugas</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#EDF1EE]">
                        @forelse ($penerimaan as $index => $item)
                            <tr class="hover:bg-[#FAFCFA]">
                                <td class="px-4 py-3">
                                    {{ $penerimaan->firstItem() + $index }}
                                </td>

                                <td class="px-4 py-3 font-semibold text-[#176B43]">
                                    {{ $item->no_penerimaan }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $item->no_faktur }}
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $item->tanggal?->format('d/m/Y') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $item->supplier?->nama_supplier ?? '-' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $item->jenis_sumber }}
                                </td>

                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">
                                    Rp {{ number_format((float) $item->total_penerimaan, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $item->user?->name ?? '-' }}
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <a href="{{ route('penerimaan.show', $item->id_penerimaan) }}"
                                       class="font-semibold text-[#176B43] hover:underline">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9"
                                    class="px-4 py-12 text-center text-[#849188]">
                                    Belum ada data penerimaan barang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#E8EEE9] px-4 py-3">
                {{ $penerimaan->links() }}
            </div>
        </div>
    </div>
@endsection
