@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
        $canQuarantine = $currentUser->hasPermission('stok:quarantine_ed');
    @endphp

    @if ($errors->any())
        <x-alert variant="danger" icon="alert">
            {{ $errors->first() }}
        </x-alert>
    @endif

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Daftar Batch Kedaluwarsa</div>
                <div class="panel-sub">
                    Batch kedaluwarsa otomatis dikecualikan dari penjualan. Pengeluaran batch (karantina) dilakukan oleh Apoteker.
                </div>
            </div>

            <a href="{{ route('stok.index') }}" class="btn btn-outline btn-sm shrink-0">
                &larr; Kembali ke Stok Batch
            </a>
        </div>

        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th>No. Batch</th>
                        <th>Kedaluwarsa</th>
                        <th>Sisa Stok</th>
                        <th>Supplier</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        @php
                            $satuanNama = $batch->barang?->satuanJual?->nama_satuan ?? 'unit';
                        @endphp
                        <tr>
                            <td>
                                <div class="font-bold text-pharmacy-text">{{ $batch->barang?->nama_barang ?? '-' }}</div>
                                <div class="mono text-[0.75rem] text-pharmacy-muted">{{ $batch->barang?->kode_barang ?? '' }}</div>
                            </td>
                            <td class="mono font-semibold text-pharmacy-text">{{ $batch->nomor_batch }}</td>
                            <td>
                                <x-badge variant="danger">
                                    ED {{ $batch->tanggal_kadaluarsa->translatedFormat('M Y') }}
                                </x-badge>
                            </td>
                            <td class="font-extrabold text-pharmacy-text">{{ $batch->stok }} {{ $satuanNama }}</td>
                            <td class="text-pharmacy-muted">{{ $batch->barang?->supplier?->nama_supplier ?? 'Tanpa supplier' }}</td>
                            <td class="text-right">
                                @if ($canQuarantine)
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-xs js-quarantine-btn"
                                        data-action="{{ route('stok.quarantine', $batch) }}"
                                        data-barang="{{ $batch->barang?->nama_barang ?? '-' }}"
                                        data-batch="{{ $batch->nomor_batch }}"
                                        data-stok="{{ $batch->stok }} {{ $satuanNama }}"
                                    >
                                        Keluarkan Batch
                                    </button>
                                @else
                                    <span class="text-[0.76rem] text-pharmacy-muted">Khusus Apoteker</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-pharmacy-muted">
                                Tidak ada batch kedaluwarsa yang memiliki sisa stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($canQuarantine)
        <x-modal id="quarantineModal" title="Keluarkan Batch Kedaluwarsa" maxWidth="440px">
            <form id="quarantineForm" method="POST" action="" class="flex flex-col gap-3">
                @csrf

                <div class="p-3 rounded-lg border border-pharmacy-border bg-pharmacy-bg text-[0.82rem]">
                    <div class="font-bold text-pharmacy-text" id="quarantineBarang">-</div>
                    <div class="text-pharmacy-muted mt-0.5">
                        Batch <code id="quarantineBatch" class="mono">-</code> &bull;
                        Sisa stok: <strong id="quarantineStok">-</strong>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label for="quarantine_tindakan">Alasan Pengeluaran</label>
                    <select id="quarantine_tindakan" name="tindakan" class="input-field" required>
                        <option value="Dimusnahkan">Dimusnahkan</option>
                        <option value="Diretur ke Supplier">Diretur ke Supplier</option>
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label for="quarantine_catatan">Catatan Tambahan (Opsional)</label>
                    <input
                        type="text"
                        id="quarantine_catatan"
                        name="catatan"
                        class="input-field"
                        placeholder="Misal: Berita acara pemusnahan ED"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="quarantineModal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-danger btn-sm">
                        Keluarkan &amp; Nolkan Stok
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('quarantineForm');
            const barangEl = document.getElementById('quarantineBarang');
            const batchEl = document.getElementById('quarantineBatch');
            const stokEl = document.getElementById('quarantineStok');

            document.querySelectorAll('.js-quarantine-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!form) return;
                    form.action = btn.getAttribute('data-action') || '';
                    if (barangEl) barangEl.textContent = btn.getAttribute('data-barang') || '-';
                    if (batchEl) batchEl.textContent = btn.getAttribute('data-batch') || '-';
                    if (stokEl) stokEl.textContent = btn.getAttribute('data-stok') || '-';
                    window.openModal?.('quarantineModal');
                });
            });
        });
    </script>
@endpush
