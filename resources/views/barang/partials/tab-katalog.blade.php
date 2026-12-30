@php
    /** @var \App\Services\Barang\BarangCatalogService $service */
    $service = $catalogService ?? app(\App\Services\Barang\BarangCatalogService::class);
    $currentView = $viewMode ?? 'card';
    $filters = $catalogFilters ?? $service->normalizeFilters([
        'search' => request('search'),
        'jenis_barang' => request('jenis_barang'),
        'golongan_obat' => request('golongan_obat'),
        'kondisi_stok' => $kondisiStok ?? request('kondisi_stok'),
        'status' => request('status'),
        'id_kategori' => request('id_kategori'),
        'id_supplier' => request('id_supplier'),
    ]);
    $currentKondisi = $filters['kondisi_stok'];

    $baseFilterParams = array_filter([
        'tab' => 'katalog',
        'search' => $filters['search'],
        'jenis_barang' => $filters['jenis_barang'],
        'golongan_obat' => $filters['golongan_obat'],
        'kondisi_stok' => $currentKondisi,
        'status' => $filters['status'],
        'id_kategori' => $filters['id_kategori'],
        'id_supplier' => $filters['id_supplier'],
    ], static fn (mixed $v): bool => $v !== null && $v !== '');

    $isFiltered = $hasActiveFilter ?? $service->hasActiveFilters($filters);
    $totalItems = method_exists($barangs, 'total') ? $barangs->total() : $barangs->count();
    $summary = $catalogSummary ?? null;
@endphp

<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">Daftar Obat ({{ $totalItems }} item)</div>
            <div class="panel-sub">Pilih card obat untuk melihat rincian batch FEFO, foto lokal, riwayat harga, dan kalkulator margin.</div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div
                class="inline-flex overflow-hidden rounded-lg border"
                style="border-color: var(--color-border);"
                role="group"
                aria-label="Mode tampilan katalog"
            >
                <a
                    href="{{ route('barang.index', array_merge($baseFilterParams, ['view' => 'card'])) }}"
                    class="btn btn-xs {{ $currentView === 'card' ? 'btn-tint' : 'btn-outline' }}"
                    style="border: none; border-radius: 0;"
                    aria-current="{{ $currentView === 'card' ? 'true' : 'false' }}"
                >
                    <x-icon name="grid" :size="14" />
                    <span>Card</span>
                </a>
                <a
                    href="{{ route('barang.index', array_merge($baseFilterParams, ['view' => 'table'])) }}"
                    class="btn btn-xs {{ $currentView === 'table' ? 'btn-tint' : 'btn-outline' }}"
                    style="border: none; border-radius: 0;"
                    aria-current="{{ $currentView === 'table' ? 'true' : 'false' }}"
                >
                    <x-icon name="list" :size="14" />
                    <span>Tabel</span>
                </a>
            </div>

            @if ($canCrudBarang ?? false)
                <a href="{{ route('barang.create') }}" class="btn btn-primary btn-sm shrink-0">
                    + Tambah Obat Baru
                </a>
            @endif
        </div>
    </div>

    @if (is_array($summary) && ($summary['total'] ?? 0) > 0)
        <div class="catalog-quick-chips" role="navigation" aria-label="Filter cepat kondisi stok katalog">
            <a
                href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView]) }}"
                class="catalog-chip {{ $currentKondisi === '' && ! $isFiltered ? 'active' : '' }}"
            >
                <span>Semua Katalog</span>
                <strong class="mono">{{ $summary['total'] }}</strong>
            </a>
            <a
                href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView, 'kondisi_stok' => 'menipis']) }}"
                class="catalog-chip catalog-chip-warn {{ $currentKondisi === 'menipis' ? 'active' : '' }}"
            >
                <span>Stok Menipis</span>
                <strong class="mono">{{ $summary['menipis'] }}</strong>
            </a>
            <a
                href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView, 'kondisi_stok' => 'habis']) }}"
                class="catalog-chip catalog-chip-danger {{ $currentKondisi === 'habis' ? 'active' : '' }}"
            >
                <span>Stok Habis</span>
                <strong class="mono">{{ $summary['habis'] }}</strong>
            </a>
            <a
                href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView, 'kondisi_stok' => 'ed']) }}"
                class="catalog-chip catalog-chip-danger {{ $currentKondisi === 'ed' ? 'active' : '' }}"
            >
                <span>Batch ED / Near-ED</span>
                <strong class="mono">{{ $summary['ed_atau_near_ed'] }}</strong>
            </a>
        </div>
    @endif

    <div class="toolbar">
        <form method="GET" action="{{ route('barang.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
            <input type="hidden" name="tab" value="katalog" />
            <input type="hidden" name="view" value="{{ $currentView }}" />

            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                class="input-field input-sm"
                style="max-width: 245px;"
                placeholder="Cari nama, kandungan, atau kode..."
                aria-label="Cari obat berdasarkan nama, kandungan, atau kode"
            />

            <select
                name="jenis_barang"
                class="select-field input-sm"
                style="max-width: 155px;"
                aria-label="Filter jenis barang"
                onchange="this.form.submit()"
            >
                <option value="">Semua Jenis</option>
                @foreach ($jenisBarang ?? $service::JENIS_OPTIONS as $jenis)
                    <option value="{{ $jenis }}" @selected($filters['jenis_barang'] === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>

            <select
                name="golongan_obat"
                class="select-field input-sm"
                style="max-width: 160px;"
                aria-label="Filter golongan obat"
                onchange="this.form.submit()"
            >
                <option value="">Semua Golongan</option>
                @foreach ($golonganObat ?? $service::GOLONGAN_OPTIONS as $golongan)
                    <option value="{{ $golongan }}" @selected($filters['golongan_obat'] === $golongan)>
                        Gol. {{ $golongan }}
                    </option>
                @endforeach
            </select>

            <select
                name="kondisi_stok"
                class="select-field input-sm"
                style="max-width: 185px;"
                aria-label="Filter kondisi stok"
                onchange="this.form.submit()"
            >
                <option value="">Semua Kondisi Stok</option>
                <option value="tersedia" @selected($currentKondisi === 'tersedia')>Stok Tersedia</option>
                <option value="menipis" @selected($currentKondisi === 'menipis')>Stok Menipis</option>
                <option value="habis" @selected($currentKondisi === 'habis')>Stok Habis (0)</option>
                <option value="ed" @selected($currentKondisi === 'ed')>Ada Batch ED / Near-ED</option>
            </select>

            <select
                name="id_kategori"
                class="select-field input-sm"
                style="max-width: 165px;"
                aria-label="Filter kategori"
                onchange="this.form.submit()"
            >
                <option value="">Semua Kategori</option>
                @foreach ($kategoris as $kategori)
                    <option
                        value="{{ $kategori->id_kategori }}"
                        @selected($filters['id_kategori'] === (string) $kategori->id_kategori)
                    >
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>

            <select
                name="id_supplier"
                class="select-field input-sm"
                style="max-width: 175px;"
                aria-label="Filter supplier"
                onchange="this.form.submit()"
            >
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $supplier)
                    <option
                        value="{{ $supplier->id_supplier }}"
                        @selected($filters['id_supplier'] === (string) $supplier->id_supplier)
                    >
                        {{ $supplier->nama_supplier }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-tint btn-sm">Cari</button>

            @if ($isFiltered)
                <a href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView]) }}" class="btn btn-outline btn-sm">
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if ($currentView === 'card')
        <div class="catalog-grid">
            @forelse ($barangs as $barang)
                @include('barang.partials.drug-card', [
                    'barang' => $barang,
                    'catalogService' => $service,
                    'canEditPrice' => $canEditPrice ?? false,
                    'canCrudBarang' => $canCrudBarang ?? false,
                ])
            @empty
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <div>Tidak ada obat yang cocok dengan filter pencarian.</div>
                    @if ($isFiltered)
                        <a href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView]) }}" class="btn btn-outline btn-sm">
                            Reset Filter
                        </a>
                    @elseif ($canCrudBarang ?? false)
                        <a href="{{ route('barang.create') }}" class="btn btn-primary btn-sm">
                            + Tambah Obat Baru
                        </a>
                    @endif
                </div>
            @endforelse
        </div>
    @else
        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Obat</th>
                        <th>Jenis &amp; Gol.</th>
                        <th>Supplier</th>
                        <th class="text-right">Harga Beli</th>
                        <th class="text-right">Harga Jual</th>
                        <th class="text-right">Stok Valid</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($barangs as $barang)
                        @php
                            $row = $service->buildCardViewModel($barang);
                        @endphp
                        <tr @if ($row['is_inactive']) style="opacity: 0.6;" @endif>
                            <td class="mono"><strong>{{ $barang->kode_barang }}</strong></td>
                            <td>
                                <a
                                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
                                    class="font-bold text-pharmacy-text underline underline-offset-2 hover:text-pharmacy-primary-ink"
                                >
                                    {{ $barang->nama_barang }}
                                </a>
                                @if ($row['is_inactive'])
                                    <x-badge variant="muted" class="ml-1">Nonaktif</x-badge>
                                @endif
                                <div class="text-[0.72rem] text-pharmacy-muted">
                                    {{ $barang->kandungan }} &bull; {{ $barang->bentuk_sediaan }}
                                </div>
                            </td>
                            <td>
                                <x-badge :variant="$row['jenis_variant']">{{ $barang->jenis_barang }}</x-badge>
                                <small class="text-pharmacy-muted ml-1">{{ $barang->golongan_obat }}</small>
                            </td>
                            <td class="text-[0.78rem]">
                                {{ $row['supplier_nama'] }}
                            </td>
                            <td class="text-right mono">
                                {{ $row['harga_beli_rp'] }}
                            </td>
                            <td class="text-right mono">
                                <strong>{{ $row['harga_jual_rp'] }}</strong>
                            </td>
                            <td class="text-right mono">
                                <strong>{{ $row['valid_stock'] }} {{ $row['satuan_jual'] }}</strong>
                                <div class="mt-0.5">
                                    <x-badge :variant="$row['availability']['variant']">{{ $row['availability']['label'] }}</x-badge>
                                </div>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($canEditPrice ?? false)
                                        <a href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}" class="btn btn-tint btn-xs">
                                            <x-icon name="calc" :size="13" />
                                            <span>Harga</span>
                                        </a>
                                    @endif

                                    @if ($canCrudBarang ?? false)
                                        <a href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'edit']) }}" class="btn btn-outline btn-xs">
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('barang.toggle-status', $barang) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="btn btn-outline btn-xs"
                                                style="{{ ! $row['is_inactive'] ? 'color: var(--color-danger);' : 'color: var(--color-success);' }}"
                                            >
                                                {{ ! $row['is_inactive'] ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <div>Tidak ada obat yang cocok dengan filter pencarian.</div>
                                    @if ($isFiltered)
                                        <a href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView]) }}" class="btn btn-outline btn-xs">
                                            Reset Filter
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if (method_exists($barangs, 'hasPages') && $barangs->hasPages())
        <div class="px-5 py-3 border-t flex flex-wrap items-center justify-between gap-2 text-[0.78rem] text-pharmacy-muted" style="border-color: var(--color-border);">
            <div>
                Menampilkan <strong class="text-pharmacy-text">{{ $barangs->firstItem() }}–{{ $barangs->lastItem() }}</strong>
                dari <strong class="text-pharmacy-text">{{ $barangs->total() }}</strong> obat
            </div>
            <div>
                {{ $barangs->withQueryString()->links() }}
            </div>
        </div>
    @endif
</div>
