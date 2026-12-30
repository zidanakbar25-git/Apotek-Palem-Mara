@php
    /** @var \App\Services\Barang\BarangCatalogService $service */
    $service = $catalogService ?? app(\App\Services\Barang\BarangCatalogService::class);
    $card = $service->buildCardViewModel($barang);
@endphp

<article
    class="drug-card {{ $card['is_inactive'] ? 'inactive' : '' }}"
    data-drug-card="{{ $barang->kode_barang }}"
>
    <a
        href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
        class="drug-card-trigger"
        aria-label="Buka detail {{ $barang->nama_barang }}"
    >
        <div class="drug-thumb">
            @if ($card['foto_url'])
                <img
                    src="{{ $card['foto_url'] }}"
                    alt="Foto {{ $barang->nama_barang }}"
                    width="280"
                    height="146"
                    loading="lazy"
                    decoding="async"
                />
            @else
                <div class="flex flex-col items-center gap-[0.35rem]" style="color: var(--color-primary-ink);">
                    <div
                        class="flex items-center justify-center rounded-xl border"
                        style="width: 48px; height: 48px; background: rgba(255,255,255,0.84); border-color: var(--color-border);"
                    >
                        <x-icon :name="$card['placeholder_icon']" :size="24" />
                    </div>
                    <div class="text-[0.72rem] font-bold uppercase tracking-[0.03em]">
                        {{ $card['bentuk_label'] }}
                    </div>
                    <div class="text-[0.68rem] text-pharmacy-muted">Belum ada foto</div>
                </div>
            @endif

            <div class="drug-thumb-badges">
                <x-badge :variant="$card['jenis_variant']">{{ $barang->jenis_barang }}</x-badge>
                <x-badge :variant="$card['availability']['variant']">{{ $card['availability']['label'] }}</x-badge>
            </div>
        </div>

        <div class="drug-card-body">
            <div class="flex items-center justify-between gap-1.5">
                <span class="mono text-[0.71rem] font-bold text-pharmacy-muted">
                    {{ $barang->kode_barang }} &bull; Gol. {{ $barang->golongan_obat }}
                </span>
                @if ($card['is_inactive'])
                    <x-badge variant="muted">Nonaktif</x-badge>
                @endif
            </div>

            <div class="font-extrabold text-[0.95rem] leading-[1.25] text-pharmacy-text">
                {{ $barang->nama_barang }}
            </div>

            <div class="text-[0.75rem] text-pharmacy-muted line-clamp-2">
                {{ $barang->kandungan }}
            </div>

            <div class="drug-card-meta">
                <span class="drug-meta-pill" title="Kategori Margin">
                    <x-icon name="tag" :size="11" />
                    <span>{{ $card['kategori_nama'] }}</span>
                </span>
                <span class="drug-meta-pill" title="Supplier Utama">
                    <x-icon name="truck" :size="11" />
                    <span>{{ $card['supplier_nama'] }}</span>
                </span>
            </div>

            <div class="text-[0.74rem] text-pharmacy-muted mt-auto pt-[0.35rem]">
                Stok Valid:
                <strong style="color: {{ $card['stock_color'] }};">
                    {{ $card['valid_stock'] }} {{ $card['satuan_jual'] }}
                </strong>
                @if ($card['near_ed_stock'] > 0)
                    &bull; <strong style="color: var(--color-warning);">{{ $card['near_ed_stock'] }} Near-ED</strong>
                @endif
                @if ($card['expired_stock'] > 0)
                    &bull; <strong style="color: var(--color-danger);">{{ $card['expired_stock'] }} ED</strong>
                @endif
            </div>
        </div>
    </a>

    <div class="drug-card-footer">
        <div>
            <div class="text-[0.68rem] text-pharmacy-muted">
                Jual / {{ $card['satuan_jual'] }}
                <span class="mono">(Beli: {{ $card['harga_beli_rp'] }})</span>
            </div>
            <strong class="mono text-[1.02rem]" style="color: var(--color-primary-ink);">
                {{ $card['harga_jual_rp'] }}
            </strong>
        </div>

        <div class="inline-flex items-center gap-1.5">
            @if ($canEditPrice ?? false)
                <a
                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}"
                    class="btn btn-tint btn-xs"
                >
                    <x-icon :name="$card['price_action_icon']" :size="13" />
                    <span>{{ $card['price_action_label'] }}</span>
                </a>
            @else
                <a
                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
                    class="btn btn-outline btn-xs"
                >
                    <x-icon name="eye" :size="13" />
                    <span>Detail</span>
                </a>
            @endif
        </div>
    </div>
</article>
