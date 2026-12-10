<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">Daftar Obat ({{ $barangs->count() }} item)</div>
            <div class="panel-sub">Katalog obat aktif dan nonaktif beserta kategori, supplier, serta harga jual.</div>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table-apm">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Obat</th>
                    <th>Jenis &amp; Gol.</th>
                    <th>Kategori Margin</th>
                    <th>Supplier</th>
                    <th class="text-right">Harga Beli</th>
                    <th class="text-right">Harga Jual</th>
                    <th class="text-right">Stok Valid</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangs as $barang)
                    @php
                        $todayStart = now()->startOfDay();
                        $validStok = $barang->batchBarang
                            ->filter(fn ($b) => ! $b->status_karantina && $b->tanggal_kadaluarsa && $b->tanggal_kadaluarsa->gte($todayStart))
                            ->sum('stok');
                        $jenisVariant = match ($barang->jenis_barang) {
                            'Konsinyasi' => 'info',
                            'Prekursor' => 'warning',
                            default => 'secondary',
                        };
                    @endphp
                    <tr @if ($barang->status !== 'Aktif') style="opacity: 0.6;" @endif>
                        <td class="mono"><strong>{{ $barang->kode_barang }}</strong></td>
                        <td>
                            <div class="font-bold text-pharmacy-text">{{ $barang->nama_barang }}</div>
                            <div class="text-[0.72rem] text-pharmacy-muted">
                                {{ $barang->kandungan }} &bull; {{ $barang->bentuk_sediaan }}
                            </div>
                        </td>
                        <td>
                            <x-badge :variant="$jenisVariant">{{ $barang->jenis_barang }}</x-badge>
                            <small class="text-pharmacy-muted ml-1">{{ $barang->golongan_obat }}</small>
                        </td>
                        <td class="text-[0.8rem]">
                            {{ $barang->kategori?->nama_kategori ?? '-' }}
                        </td>
                        <td class="text-[0.8rem]">
                            {{ $barang->supplier?->nama_supplier ?? '-' }}
                        </td>
                        <td class="text-right mono">
                            Rp {{ number_format((float) $barang->harga_beli, 0, ',', '.') }}
                        </td>
                        <td class="text-right mono">
                            <strong>Rp {{ number_format((float) $barang->harga_jual, 0, ',', '.') }}</strong>
                        </td>
                        <td class="text-right mono">
                            <strong>{{ $validStok }} {{ $barang->satuanJual?->nama_satuan ?? '' }}</strong>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div>Belum ada data katalog obat yang dimuat.</div>
                                <div class="text-[0.78rem]">
                                    Anda dapat mengelola master <strong>Supplier</strong> dan <strong>Kategori &amp; Margin</strong> melalui tab di atas.
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
