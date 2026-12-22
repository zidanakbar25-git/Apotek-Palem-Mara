@php
    $currentView = $viewMode ?? 'card';
    $currentKondisi = $kondisiStok ?? '';
    $baseFilterParams = array_filter([
        'tab' => 'katalog',
        'search' => request('search'),
        'jenis_barang' => request('jenis_barang'),
        'kondisi_stok' => $currentKondisi,
        'golongan_obat' => request('golongan_obat'),
        'id_kategori' => request('id_kategori'),
        'id_supplier' => request('id_supplier'),
    ], static fn (mixed $v): bool => $v !== null && $v !== '');

    $hasActiveFilter = request()->hasAny([
        'search',
        'jenis_barang',
        'kondisi_stok',
        'golongan_obat',
        'id_kategori',
        'id_supplier',
    ]) && collect([
        request('search'),
        request('jenis_barang'),
        $currentKondisi,
        request('golongan_obat'),
        request('id_kategori'),
        request('id_supplier'),
    ])->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty();

    $totalItems = method_exists($barangs, 'total') ? $barangs->total() : $barangs->count();
@endphp

<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">Daftar Obat ({{ $totalItems }} item)</div>
            <div class="panel-sub">Pilih obat untuk melihat rincian batch, foto, data master, dan pengaturan harga.</div>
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

    <div class="toolbar">
        <form method="GET" action="{{ route('barang.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
            <input type="hidden" name="tab" value="katalog" />
            <input type="hidden" name="view" value="{{ $currentView }}" />

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                class="input-field input-sm"
                style="max-width: 260px;"
                placeholder="Cari nama, kandungan, atau kode..."
                aria-label="Cari obat berdasarkan nama, kandungan, atau kode"
            />

            <select name="jenis_barang" class="select-field input-sm" style="max-width: 165px;" aria-label="Filter jenis barang" onchange="this.form.submit()">
                <option value="">Semua Jenis</option>
                @foreach ($jenisBarang ?? [] as $jenis)
                    <option value="{{ $jenis }}" @selected(request('jenis_barang') === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>

            <select name="kondisi_stok" class="select-field input-sm" style="max-width: 185px;" aria-label="Filter kondisi stok" onchange="this.form.submit()">
                <option value="">Semua Kondisi Stok</option>
                <option value="habis" @selected($currentKondisi === 'habis')>Stok Habis (0)</option>
                <option value="menipis" @selected($currentKondisi === 'menipis')>Stok Menipis</option>
                <option value="ed" @selected($currentKondisi === 'ed')>Ada Batch ED / Near-ED</option>
            </select>

            <select name="id_kategori" class="select-field input-sm" style="max-width: 170px;" aria-label="Filter kategori" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach ($kategoris as $kategori)
                    <option
                        value="{{ $kategori->id_kategori }}"
                        @selected((string) request('id_kategori') === (string) $kategori->id_kategori)
                    >
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>

            <select name="id_supplier" class="select-field input-sm" style="max-width: 180px;" aria-label="Filter supplier" onchange="this.form.submit()">
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $supplier)
                    <option
                        value="{{ $supplier->id_supplier }}"
                        @selected((string) request('id_supplier') === (string) $supplier->id_supplier)
                    >
                        {{ $supplier->nama_supplier }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-tint btn-sm">Cari</button>

            @if ($hasActiveFilter)
                <a href="{{ route('barang.index', ['tab' => 'katalog', 'view' => $currentView]) }}" class="btn btn-outline btn-sm">
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if ($currentView === 'card')
        <div class="catalog-grid">
            @forelse ($barangs as $barang)
                @php
                    $validStok = $barang->activeStock();
                    $expStok = $barang->expiredStock();
                    $avail = $barang->availabilityMeta();
                    $satJual = $barang->satuanJual?->nama_satuan ?? 'Satuan';
                    $fotoSrc = $barang->resolvedFotoUrl();
                    $jenisVariant = match ($barang->jenis_barang) {
                        'Konsinyasi' => 'info',
                        'Prekursor' => 'warning',
                        default => 'secondary',
                    };
                    $stokColor = $validStok <= 0
                        ? 'var(--color-danger)'
                        : ($validStok <= $barang->stok_minimum ? 'var(--color-warning)' : 'var(--color-text-primary)');
                @endphp
                <article class="drug-card {{ $barang->status !== 'Aktif' ? 'inactive' : '' }}">
                    <a
                        href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
                        class="drug-card-trigger"
                        aria-label="Buka detail {{ $barang->nama_barang }}"
                    >
                        <div class="drug-thumb">
                            @if ($fotoSrc)
                                <img src="{{ $fotoSrc }}" alt="{{ $barang->nama_barang }}" width="280" height="146" loading="lazy" />
                            @else
                                <div class="flex flex-col items-center gap-[0.35rem]" style="color: var(--color-primary-ink);">
                                    <div
                                        class="flex items-center justify-center rounded-xl border"
                                        style="width: 48px; height: 48px; background: rgba(255,255,255,0.82); border-color: var(--color-border);"
                                    >
                                        <x-icon :name="$barang->placeholderIconName()" :size="24" />
                                    </div>
                                    <div class="text-[0.72rem] font-bold uppercase tracking-[0.03em]">
                                        {{ $barang->bentuk_sediaan ?: 'Obat' }}
                                    </div>
                                    <div class="text-[0.68rem] text-pharmacy-muted">Belum ada foto</div>
                                </div>
                            @endif

                            <div class="drug-thumb-badges">
                                <x-badge :variant="$jenisVariant">{{ $barang->jenis_barang }}</x-badge>
                                <x-badge :variant="$avail['variant']">{{ $avail['label'] }}</x-badge>
                            </div>
                        </div>

                        <div class="drug-card-body">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="mono text-[0.71rem] font-bold text-pharmacy-muted">
                                    {{ $barang->kode_barang }} &bull; Gol. {{ $barang->golongan_obat }}
                                </span>
                                @if ($barang->status !== 'Aktif')
                                    <x-badge variant="muted">Nonaktif</x-badge>
                                @endif
                            </div>

                            <div class="font-extrabold text-[0.95rem] leading-[1.25] text-pharmacy-text">
                                {{ $barang->nama_barang }}
                            </div>

                            <div class="text-[0.75rem] text-pharmacy-muted">
                                {{ $barang->kandungan }}
                            </div>

                            <div class="text-[0.74rem] text-pharmacy-muted mt-auto pt-[0.35rem]">
                                Stok Valid:
                                <strong style="color: {{ $stokColor }};">{{ $validStok }} {{ $satJual }}</strong>
                                @if ($expStok > 0)
                                    &bull; <strong style="color: var(--color-danger);">{{ $expStok }} ED</strong>
                                @endif
                            </div>
                        </div>
                    </a>

                    <div class="drug-card-footer">
                        <div>
                            <div class="text-[0.68rem] text-pharmacy-muted">
                                Jual / {{ $satJual }}
                                <span class="mono">(Beli: Rp {{ number_format((int) round((float) $barang->harga_beli), 0, ',', '.') }})</span>
                            </div>
                            <strong class="mono text-[1.02rem]" style="color: var(--color-primary-ink);">
                                Rp {{ number_format((int) round((float) $barang->harga_jual), 0, ',', '.') }}
                            </strong>
                        </div>

                        @if ($canEditPrice ?? false)
                            <a
                                href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'harga']) }}"
                                class="btn btn-tint btn-xs"
                            >
                                <x-icon :name="$barang->jenis_barang === 'Konsinyasi' ? 'edit' : 'calc'" :size="13" />
                                <span>{{ $barang->jenis_barang === 'Konsinyasi' ? 'Harga Manual' : 'Update Harga' }}</span>
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <div>Tidak ada obat yang cocok dengan filter pencarian.</div>
                    @if ($hasActiveFilter)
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
                            $validStok = $barang->activeStock();
                            $avail = $barang->availabilityMeta();
                            $satJual = $barang->satuanJual?->nama_satuan ?? '';
                            $jenisVariant = match ($barang->jenis_barang) {
                                'Konsinyasi' => 'info',
                                'Prekursor' => 'warning',
                                default => 'secondary',
                            };
                        @endphp
                        <tr @if ($barang->status !== 'Aktif') style="opacity: 0.6;" @endif>
                            <td class="mono"><strong>{{ $barang->kode_barang }}</strong></td>
                            <td>
                                <a
                                    href="{{ route('barang.show', ['barang' => $barang, 'tab' => 'ringkasan']) }}"
                                    class="font-bold text-pharmacy-text underline underline-offset-2 hover:text-pharmacy-primary-ink"
                                >
                                    {{ $barang->nama_barang }}
                                </a>
                                @if ($barang->status !== 'Aktif')
                                    <x-badge variant="muted" class="ml-1">Nonaktif</x-badge>
                                @endif
                                <div class="text-[0.72rem] text-pharmacy-muted">
                                    {{ $barang->kandungan }} &bull; {{ $barang->bentuk_sediaan }}
                                </div>
                            </td>
                            <td>
                                <x-badge :variant="$jenisVariant">{{ $barang->jenis_barang }}</x-badge>
                                <small class="text-pharmacy-muted ml-1">{{ $barang->golongan_obat }}</small>
                            </td>
                            <td class="text-[0.78rem]">
                                {{ $barang->supplier?->nama_supplier ?? '-' }}
                            </td>
                            <td class="text-right mono">
                                Rp {{ number_format((int) round((float) $barang->harga_beli), 0, ',', '.') }}
                            </td>
                            <td class="text-right mono">
                                <strong>Rp {{ number_format((int) round((float) $barang->harga_jual), 0, ',', '.') }}</strong>
                            </td>
                            <td class="text-right mono">
                                <strong>{{ $validStok }} {{ $satJual }}</strong>
                                <div class="mt-0.5">
                                    <x-badge :variant="$avail['variant']">{{ $avail['label'] }}</x-badge>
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
                                                style="{{ $barang->status === 'Aktif' ? 'color: var(--color-danger);' : 'color: var(--color-success);' }}"
                                            >
                                                {{ $barang->status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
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
                                    @if ($hasActiveFilter)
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
