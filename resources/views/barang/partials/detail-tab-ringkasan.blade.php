<div class="flex flex-col gap-4">
    <div
        class="grid-3 rounded-lg border p-[0.9rem] text-[0.83rem]"
        style="background: var(--color-bg); border-color: var(--color-border);"
    >
        <div>
            <span class="text-pharmacy-muted">Kandungan Aktif:</span><br />
            <strong>{{ $barang->kandungan }}</strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Sediaan &amp; Kemasan:</span><br />
            <strong>{{ $drugSummary['kemasan_label'] }}</strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Supplier Utama:</span><br />
            <strong>{{ $drugSummary['supplier_nama'] }}</strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Kategori Margin:</span><br />
            <strong>{{ $drugSummary['kategori_label'] }}</strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Harga Beli / Modal:</span><br />
            <strong class="mono">{{ $drugSummary['harga_beli_rp'] }} / {{ $drugSummary['satuan_jual'] }}</strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Harga Jual Saat Ini:</span><br />
            <strong class="mono text-[0.98rem]" style="color: var(--color-primary-ink);">
                {{ $drugSummary['harga_jual_rp'] }} / {{ $drugSummary['satuan_jual'] }}
            </strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Stok Minimum Peringatan:</span><br />
            <strong class="mono">{{ $barang->stok_minimum }} {{ $drugSummary['satuan_jual'] }}</strong>
        </div>
        <div>
            <span class="text-pharmacy-muted">Total Stok Valid (FEFO):</span><br />
            <strong class="mono">{{ $drugSummary['valid_stock'] }} {{ $drugSummary['satuan_jual'] }}</strong>
            <span class="text-[0.74rem] text-pharmacy-muted">({{ $drugSummary['sellable_batches'] }} batch aktif)</span>
        </div>
        <div>
            <span class="text-pharmacy-muted">Batch ED / Near-ED:</span><br />
            <strong class="mono">
                {{ $drugSummary['expired_stock'] }} ED &bull; {{ $drugSummary['near_ed_stock'] }} Near-ED
            </strong>
        </div>
    </div>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <div>
                <div class="font-extrabold text-[0.88rem] text-pharmacy-text">Stok per Batch &amp; Kedaluwarsa</div>
                <div class="text-[0.74rem] text-pharmacy-muted">
                    Diurutkan berdasarkan prioritas kedaluwarsa terdekat (FEFO).
                </div>
            </div>
            <a
                href="{{ route('stok.index', ['tab' => 'kartu', 'barang' => $barang->id_barang]) }}"
                class="btn btn-outline btn-xs"
            >
                <x-icon name="layers" :size="13" />
                <span>Lihat Kartu Stok</span>
            </a>
        </div>

        <div class="table-wrap rounded-lg border" style="border-color: var(--color-border);">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>No. Batch</th>
                        <th>Kedaluwarsa</th>
                        <th class="text-right">Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batchRows as $batchRow)
                        <tr>
                            <td class="mono">
                                <strong>{{ $batchRow['nomor_batch'] }}</strong>
                                @if ($batchRow['is_fefo_next'])
                                    <x-badge variant="info" class="ml-1">Prioritas FEFO</x-badge>
                                @endif
                            </td>
                            <td>{{ $batchRow['ed_label'] }}</td>
                            <td class="text-right mono">{{ $batchRow['stok_label'] }}</td>
                            <td>
                                <x-badge :variant="$batchRow['status_variant']">
                                    {{ $batchRow['status_label'] }}
                                </x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-pharmacy-muted py-5">
                                Belum ada stok batch. Catat melalui Barang Masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-harga.riwayat :barang="$barang" />
</div>
