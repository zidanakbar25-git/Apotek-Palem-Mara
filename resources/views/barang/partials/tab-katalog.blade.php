<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">
                Daftar Obat ({{ method_exists($barangs, 'total') ? $barangs->total() : $barangs->count() }} item)
            </div>
            <div class="panel-sub">Katalog obat aktif dan nonaktif beserta kategori, supplier, serta harga jual.</div>
        </div>

        @if ($canCrudBarang ?? false)
            <a href="{{ route('barang.create') }}" class="btn btn-primary btn-sm shrink-0">
                <x-icon name="plus" :size="15" />
                Tambah Barang
            </a>
        @endif
    </div>

    <div class="px-5 py-3 border-b border-pharmacy-border bg-pharmacy-bg">
        <form method="GET" action="{{ route('barang.index') }}" class="flex flex-wrap items-end gap-2">
            <input type="hidden" name="tab" value="katalog" />

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                class="input-field"
                style="min-height: 36px; width: 220px;"
                placeholder="Cari kode, nama, kandungan..."
                aria-label="Cari barang"
            />

            <select name="jenis_barang" class="input-field" style="min-height: 36px; width: 150px;" aria-label="Filter jenis barang">
                <option value="">Semua Jenis</option>
                @foreach ($jenisBarang ?? [] as $jenis)
                    <option value="{{ $jenis }}" @selected(request('jenis_barang') === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>

            <select name="golongan_obat" class="input-field" style="min-height: 36px; width: 150px;" aria-label="Filter golongan obat">
                <option value="">Semua Golongan</option>
                @foreach ($golonganObat ?? [] as $golongan)
                    <option value="{{ $golongan }}" @selected(request('golongan_obat') === $golongan)>{{ $golongan }}</option>
                @endforeach
            </select>

            <select name="id_kategori" class="input-field" style="min-height: 36px; width: 165px;" aria-label="Filter kategori">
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

            <select name="id_supplier" class="input-field" style="min-height: 36px; width: 175px;" aria-label="Filter supplier">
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

            <button type="submit" class="btn btn-primary btn-sm">Filter</button>

            @if (request()->hasAny(['search', 'jenis_barang', 'golongan_obat', 'id_kategori', 'id_supplier']))
                <a href="{{ route('barang.index', ['tab' => 'katalog']) }}" class="btn btn-sm">Reset</a>
            @endif
        </form>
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
                    <th>Status</th>
                    <th>Aksi</th>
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
                        <td>
                            @if ($barang->status === 'Aktif')
                                <x-badge variant="success">Aktif</x-badge>
                            @else
                                <x-badge variant="secondary">Nonaktif</x-badge>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-1.5">
                                @if ($canEditPrice ?? false)
                                    <a href="{{ route('barang.harga.show', $barang) }}" class="btn btn-sm">
                                        Harga
                                    </a>
                                @endif

                                @if ($canCrudBarang ?? false)
                                    <a href="{{ route('barang.edit', $barang) }}" class="btn btn-sm">
                                        Edit
                                    </a>

                                    @if ($barang->status === 'Aktif')
                                        <form
                                            method="POST"
                                            action="{{ route('barang.destroy', $barang) }}"
                                            onsubmit="return confirm('Yakin ingin menonaktifkan barang ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm" style="color: #dc2626;">
                                                Nonaktifkan
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">
                            <div class="empty-state">
                                <div>Belum ada data katalog obat yang sesuai.</div>
                                <div class="text-[0.78rem]">
                                    Anda dapat menambahkan barang baru atau mengelola master <strong>Supplier</strong> dan <strong>Kategori &amp; Margin</strong> melalui tab di atas.
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (method_exists($barangs, 'links'))
        <div class="px-5 py-3 border-t border-pharmacy-border">
            {{ $barangs->withQueryString()->links() }}
        </div>
    @endif
</div>
