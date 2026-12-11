@php
    $rp = static function (float|int $amount): string {
        $rounded = (int) round($amount);

        return ($rounded < 0 ? '-Rp ' : 'Rp ').number_format(abs($rounded), 0, ',', '.');
    };
@endphp

<div class="card rounded-xl border border-[#D8E4DD] bg-white" data-harga-riwayat>
    <div class="panel-header flex flex-wrap items-center justify-between gap-3 border-b border-[#D8E4DD] px-4 py-3.5">
        <div>
            <div class="panel-title text-[0.95rem] font-extrabold text-[#162921]">
                Catatan Perubahan Harga ({{ $records->count() }} catatan terbaru)
            </div>
            <div class="panel-sub text-[0.76rem] text-[#5A7067]">
                Riwayat kronologis perubahan Harga Beli &amp; Harga Jual per {{ $satuanJual }} yang tersimpan permanen.
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex overflow-hidden rounded-lg border border-[#D8E4DD]" role="group" aria-label="Filter jenis harga">
                <button
                    type="button"
                    class="px-2.5 py-1 text-[0.75rem] font-semibold bg-[#D8ECD9] text-[#0B6B34]"
                    data-riwayat-filter="all"
                >
                    Semua
                </button>
                <button
                    type="button"
                    class="px-2.5 py-1 text-[0.75rem] font-semibold bg-white text-[#5A7067] hover:bg-[#F6FAF7]"
                    data-riwayat-filter="Harga Beli"
                >
                    Harga Beli
                </button>
                <button
                    type="button"
                    class="px-2.5 py-1 text-[0.75rem] font-semibold bg-white text-[#5A7067] hover:bg-[#F6FAF7]"
                    data-riwayat-filter="Harga Jual"
                >
                    Harga Jual
                </button>
            </div>

            <span class="badge badge-info inline-flex items-center gap-1 rounded-full bg-[#E0F2FE] px-2.5 py-0.5 text-[0.73rem] font-bold text-[#0369A1]">
                <x-icon name="lock" :size="13" />
                Terkunci
            </span>
        </div>
    </div>

    <div class="table-wrap overflow-x-auto">
        <table class="apm-calc-table w-full border-collapse text-[0.83rem]">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Jenis Harga</th>
                    <th>Referensi</th>
                    <th class="text-right">Harga Lama</th>
                    <th class="text-right">Harga Baru</th>
                    <th class="text-right">Selisih</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    @php
                        $diff = (float) $record->harga_baru - (float) $record->harga_lama;
                        $diffPct = (float) $record->harga_lama > 0
                            ? round(($diff / (float) $record->harga_lama) * 100, 1)
                            : 0.0;
                    @endphp
                    <tr data-riwayat-row="{{ $record->jenis_harga }}">
                        <td class="apm-mono whitespace-nowrap text-[#5A7067]">
                            {{ $record->tanggal_perubahan?->format('d M Y H:i') ?? '-' }}
                        </td>
                        <td>
                            @if ($record->jenis_harga === 'Harga Jual')
                                <span class="badge badge-success inline-flex items-center rounded-full bg-[#E6F4EA] px-2.5 py-0.5 text-[0.73rem] font-bold text-[#0B6B34]">
                                    Harga Jual
                                </span>
                            @else
                                <span class="badge badge-info inline-flex items-center rounded-full bg-[#E0F2FE] px-2.5 py-0.5 text-[0.73rem] font-bold text-[#0369A1]">
                                    Harga Beli
                                </span>
                            @endif
                        </td>
                        <td class="apm-mono font-semibold text-[#162921]">{{ $record->referensi }}</td>
                        <td class="text-right apm-mono text-[#5A7067]">{{ $rp((float) $record->harga_lama) }}</td>
                        <td class="text-right apm-mono font-bold text-[#162921]">{{ $rp((float) $record->harga_baru) }}</td>
                        <td class="text-right apm-mono font-bold {{ $diff > 0 ? 'text-[#0B6B34]' : ($diff < 0 ? 'text-[#B91C1C]' : 'text-[#5A7067]') }}">
                            {{ $diff > 0 ? '+' : '' }}{{ $rp($diff) }}
                            @if ((float) $record->harga_lama > 0)
                                <span class="text-[0.71rem] font-semibold">({{ $diff > 0 ? '+' : '' }}{{ number_format($diffPct, 1, '.', '') }}%)</span>
                            @endif
                        </td>
                        <td class="text-[0.8rem] text-[#162921]">
                            {{ $record->user?->nama_lengkap ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr data-riwayat-empty>
                        <td colspan="7" class="py-8 text-center text-[#5A7067]">
                            Belum ada catatan perubahan harga untuk obat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
