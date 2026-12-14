@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $isKategoriError = $canEditCategory
        && $viewErrors->any()
        && in_array(old('_form_context'), ['kategori_create', 'kategori_edit'], true);
    $isEditingKategori = old('_form_context') === 'kategori_edit';
    $initialKategoriAction = $isEditingKategori && old('_edit_action')
        ? old('_edit_action')
        : route('barang.kategori.store');
@endphp

<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">Kategori &amp; Rentang Margin</div>
            <div class="panel-sub">Acuan persentase margin pada kalkulator harga jual.{{ ! $canEditCategory ? ' Akses hanya baca.' : '' }}</div>
        </div>

        @if ($canEditCategory)
            <button type="button" class="btn btn-primary btn-sm" id="btnAddKategori">
                + Tambah Kategori
            </button>
        @endif
    </div>

    <div class="table-wrap">
        <table class="table-apm">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th class="text-right">Margin Minimum</th>
                    <th class="text-right">Margin Maksimum</th>
                    @if ($canEditCategory)
                        <th class="text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($kategoris as $kategori)
                    <tr>
                        <td class="mono"><strong>{{ $kategori->kodeKategori() }}</strong></td>
                        <td><strong>{{ $kategori->nama_kategori }}</strong></td>
                        <td class="text-right mono">{{ $kategori->formattedMarginMin() }}</td>
                        <td class="text-right mono">{{ $kategori->formattedMarginMax() }}</td>
                        @if ($canEditCategory)
                            <td class="text-right">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-xs"
                                    data-edit-kategori
                                    data-action="{{ route('barang.kategori.update', $kategori->id_kategori) }}"
                                    data-nama="{{ $kategori->nama_kategori }}"
                                    data-min="{{ (float) $kategori->margin_min }}"
                                    data-max="{{ (float) $kategori->margin_max }}"
                                >
                                    Ubah
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canEditCategory ? 5 : 4 }}">
                            <div class="empty-state">
                                <div>Belum ada kategori &amp; rentang margin yang tercatat.</div>
                                @if ($canEditCategory)
                                    <button type="button" class="btn btn-primary btn-sm" data-trigger-add-kategori>
                                        + Tambah Kategori Pertama
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($canEditCategory)
    {{-- Modal Tambah / Ubah Kategori Margin (FR-014, FR-015 — Apoteker & Staff) --}}
    <div class="modal-backdrop" id="kategoriModal" role="dialog" aria-modal="true" aria-labelledby="kategoriModalTitle">
        <div class="card modal-card" style="max-width: 480px;">
            <div class="flex items-center justify-between gap-2">
                <h2 id="kategoriModalTitle" class="text-[1.03rem] font-extrabold text-pharmacy-text">
                    {{ $isEditingKategori ? 'Ubah Kategori Margin' : 'Tambah Kategori Margin' }}
                </h2>
                <button type="button" class="btn btn-outline btn-xs" data-close-modal="kategoriModal" aria-label="Tutup dialog">
                    <x-icon name="x" :size="15" />
                </button>
            </div>

            <form id="kategoriForm" method="POST" action="{{ $initialKategoriAction }}" class="flex flex-col gap-[0.8rem]">
                @csrf
                <input
                    type="hidden"
                    name="_method"
                    id="kategoriFormMethod"
                    value="{{ $isEditingKategori ? 'PUT' : 'POST' }}"
                />
                <input
                    type="hidden"
                    name="_form_context"
                    id="kategoriFormContext"
                    value="{{ old('_form_context', 'kategori_create') }}"
                />
                <input
                    type="hidden"
                    name="_edit_action"
                    id="kategoriEditAction"
                    value="{{ old('_edit_action', '') }}"
                />

                @if ($isKategoriError)
                    <x-alert variant="danger" icon="alert">
                        {{ $viewErrors->first() }}
                    </x-alert>
                @endif

                <div class="form-group">
                    <label for="kategoriNama">Nama Kategori</label>
                    <input
                        type="text"
                        id="kategoriNama"
                        name="nama_kategori"
                        class="input-field"
                        maxlength="100"
                        value="{{ $isKategoriError ? old('nama_kategori') : '' }}"
                        placeholder="Contoh: Fast Moving"
                        required
                    />
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="kategoriMin">Margin Minimum (%)</label>
                        <input
                            type="number"
                            id="kategoriMin"
                            name="margin_min"
                            class="input-field mono"
                            min="0"
                            max="999.99"
                            step="0.01"
                            value="{{ $isKategoriError ? old('margin_min', 15) : 15 }}"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="kategoriMax">Margin Maksimum (%)</label>
                        <input
                            type="number"
                            id="kategoriMax"
                            name="margin_max"
                            class="input-field mono"
                            min="0"
                            max="999.99"
                            step="0.01"
                            value="{{ $isKategoriError ? old('margin_max', 30) : 30 }}"
                            required
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal="kategoriModal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const storeUrl = @json(route('barang.kategori.store'));
                const shouldReopen = @json($isKategoriError);

                const titleEl = document.getElementById('kategoriModalTitle');
                const formEl = document.getElementById('kategoriForm');
                const methodInp = document.getElementById('kategoriFormMethod');
                const contextInp = document.getElementById('kategoriFormContext');
                const editActionInp = document.getElementById('kategoriEditAction');
                const namaInp = document.getElementById('kategoriNama');
                const minInp = document.getElementById('kategoriMin');
                const maxInp = document.getElementById('kategoriMax');

                if (!formEl) {
                    return;
                }

                const openCreateKategori = () => {
                    titleEl.textContent = 'Tambah Kategori Margin';
                    formEl.action = storeUrl;
                    methodInp.value = 'POST';
                    contextInp.value = 'kategori_create';
                    editActionInp.value = '';
                    namaInp.value = '';
                    minInp.value = '15';
                    maxInp.value = '30';
                    window.openModal('kategoriModal');
                };

                document.getElementById('btnAddKategori')?.addEventListener('click', openCreateKategori);
                document.querySelectorAll('[data-trigger-add-kategori]').forEach((btn) => {
                    btn.addEventListener('click', openCreateKategori);
                });

                document.querySelectorAll('[data-edit-kategori]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const actionUrl = btn.getAttribute('data-action') || storeUrl;
                        titleEl.textContent = 'Ubah Kategori Margin';
                        formEl.action = actionUrl;
                        methodInp.value = 'PUT';
                        contextInp.value = 'kategori_edit';
                        editActionInp.value = actionUrl;
                        namaInp.value = btn.getAttribute('data-nama') || '';
                        minInp.value = btn.getAttribute('data-min') || '0';
                        maxInp.value = btn.getAttribute('data-max') || '0';
                        window.openModal('kategoriModal');
                    });
                });

                formEl.addEventListener('submit', (event) => {
                    const mn = Number(minInp.value);
                    const mx = Number(maxInp.value);
                    if (mx < mn) {
                        event.preventDefault();
                        window.showToast('Margin maksimum harus ≥ minimum.', 'error');
                        maxInp.focus();
                    }
                });

                if (shouldReopen) {
                    window.openModal('kategoriModal');
                }
            });
        </script>
    @endpush
@endif
