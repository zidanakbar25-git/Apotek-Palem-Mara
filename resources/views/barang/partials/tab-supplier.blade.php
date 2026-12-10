@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $isSupplierError = $viewErrors->any() && in_array(old('_form_context'), ['supplier_create', 'supplier_edit'], true);
    $isEditingSupplier = old('_form_context') === 'supplier_edit';
    $initialSupplierAction = $isEditingSupplier && old('_edit_action')
        ? old('_edit_action')
        : route('barang.supplier.store');
@endphp

<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">Daftar Supplier</div>
            <div class="panel-sub">Jenis supplier: Kredit, COD, atau Konsinyasi</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" id="btnAddSupplier">
            + Tambah Supplier
        </button>
    </div>

    <div class="table-wrap">
        <table class="table-apm">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Supplier</th>
                    <th>Kontak</th>
                    <th>Jenis</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td><strong>{{ $supplier->kodeSupplier() }}</strong></td>
                        <td><strong>{{ $supplier->nama_supplier }}</strong></td>
                        <td>{{ $supplier->kontak }}</td>
                        <td>
                            <x-badge :variant="$supplier->badgeVariant()">
                                {{ $supplier->jenis_supplier }}
                            </x-badge>
                        </td>
                        <td class="text-right">
                            <button
                                type="button"
                                class="btn btn-outline btn-xs"
                                data-edit-supplier
                                data-action="{{ route('barang.supplier.update', $supplier->id_supplier) }}"
                                data-nama="{{ $supplier->nama_supplier }}"
                                data-kontak="{{ $supplier->kontak }}"
                                data-jenis="{{ $supplier->jenis_supplier }}"
                                data-tenor="{{ $supplier->tenor_kredit }}"
                            >
                                Ubah
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <div>Belum ada data supplier yang tercatat.</div>
                                <button type="button" class="btn btn-primary btn-sm" data-trigger-add-supplier>
                                    + Tambah Supplier Pertama
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah / Ubah Supplier (FR-016, FR-017) --}}
<div class="modal-backdrop" id="supplierModal" role="dialog" aria-modal="true" aria-labelledby="supplierModalTitle">
    <div class="card modal-card" style="max-width: 480px;">
        <div class="flex items-center justify-between gap-2">
            <h2 id="supplierModalTitle" class="text-[1.03rem] font-extrabold text-pharmacy-text">
                {{ $isEditingSupplier ? 'Ubah Supplier' : 'Tambah Supplier Baru' }}
            </h2>
            <button type="button" class="btn btn-outline btn-xs" data-close-modal="supplierModal" aria-label="Tutup dialog">
                <x-icon name="x" :size="15" />
            </button>
        </div>

        <form id="supplierForm" method="POST" action="{{ $initialSupplierAction }}" class="flex flex-col gap-[0.8rem]">
            @csrf
            <input
                type="hidden"
                name="_method"
                id="supplierFormMethod"
                value="{{ $isEditingSupplier ? 'PUT' : 'POST' }}"
            />
            <input
                type="hidden"
                name="_form_context"
                id="supplierFormContext"
                value="{{ old('_form_context', 'supplier_create') }}"
            />
            <input
                type="hidden"
                name="_edit_action"
                id="supplierEditAction"
                value="{{ old('_edit_action', '') }}"
            />

            @if ($isSupplierError)
                <x-alert variant="danger" icon="alert">
                    {{ $viewErrors->first() }}
                </x-alert>
            @endif

            <div class="form-group">
                <label for="supplierNama">Nama Supplier</label>
                <input
                    type="text"
                    id="supplierNama"
                    name="nama_supplier"
                    class="input-field"
                    maxlength="150"
                    value="{{ $isSupplierError ? old('nama_supplier') : '' }}"
                    placeholder="Contoh: PT Kimia Farma Trading"
                    required
                />
            </div>

            <div class="form-group">
                <label for="supplierKontak">Kontak / Telepon</label>
                <input
                    type="text"
                    id="supplierKontak"
                    name="kontak"
                    class="input-field"
                    maxlength="30"
                    value="{{ $isSupplierError ? old('kontak') : '' }}"
                    placeholder="Contoh: 022-6651234"
                    required
                />
            </div>

            <div class="form-group">
                <label for="supplierJenis">Jenis Supplier</label>
                <select id="supplierJenis" name="jenis_supplier" class="select-field" required>
                    @foreach (['Kredit', 'COD', 'Konsinyasi'] as $jenis)
                        <option
                            value="{{ $jenis }}"
                            @selected(($isSupplierError ? old('jenis_supplier') : 'Kredit') === $jenis)
                        >
                            {{ $jenis }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" id="supplierTenorGroup">
                <label for="supplierTenor">Tenor Kredit Default (Hari)</label>
                <input
                    type="number"
                    id="supplierTenor"
                    name="tenor_kredit"
                    class="input-field mono"
                    min="0"
                    max="365"
                    value="{{ $isSupplierError ? old('tenor_kredit', 30) : 30 }}"
                />
                <span class="form-hint">Digunakan sebagai acuan jatuh tempo saat pencatatan faktur kredit.</span>
            </div>

            <div class="flex justify-end gap-2 pt-1">
                <button type="button" class="btn btn-outline btn-sm" data-close-modal="supplierModal">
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
            const storeUrl = @json(route('barang.supplier.store'));
            const shouldReopen = @json($isSupplierError);

            const titleEl = document.getElementById('supplierModalTitle');
            const formEl = document.getElementById('supplierForm');
            const methodInp = document.getElementById('supplierFormMethod');
            const contextInp = document.getElementById('supplierFormContext');
            const editActionInp = document.getElementById('supplierEditAction');
            const namaInp = document.getElementById('supplierNama');
            const kontakInp = document.getElementById('supplierKontak');
            const jenisSel = document.getElementById('supplierJenis');
            const tenorInp = document.getElementById('supplierTenor');
            const tenorGroup = document.getElementById('supplierTenorGroup');

            if (!formEl) {
                return;
            }

            const syncTenorVisibility = () => {
                const isKredit = jenisSel.value === 'Kredit';
                tenorGroup.style.display = isKredit ? 'flex' : 'none';
                if (!isKredit) {
                    tenorInp.value = '0';
                } else if (Number(tenorInp.value) <= 0) {
                    tenorInp.value = '30';
                }
            };

            const openCreateSupplier = () => {
                titleEl.textContent = 'Tambah Supplier Baru';
                formEl.action = storeUrl;
                methodInp.value = 'POST';
                contextInp.value = 'supplier_create';
                editActionInp.value = '';
                namaInp.value = '';
                kontakInp.value = '';
                jenisSel.value = 'Kredit';
                tenorInp.value = '30';
                syncTenorVisibility();
                window.openModal('supplierModal');
            };

            jenisSel.addEventListener('change', syncTenorVisibility);
            syncTenorVisibility();

            document.getElementById('btnAddSupplier')?.addEventListener('click', openCreateSupplier);
            document.querySelectorAll('[data-trigger-add-supplier]').forEach((btn) => {
                btn.addEventListener('click', openCreateSupplier);
            });

            document.querySelectorAll('[data-edit-supplier]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const actionUrl = btn.getAttribute('data-action') || storeUrl;
                    titleEl.textContent = 'Ubah Supplier';
                    formEl.action = actionUrl;
                    methodInp.value = 'PUT';
                    contextInp.value = 'supplier_edit';
                    editActionInp.value = actionUrl;
                    namaInp.value = btn.getAttribute('data-nama') || '';
                    kontakInp.value = btn.getAttribute('data-kontak') || '';
                    jenisSel.value = btn.getAttribute('data-jenis') || 'Kredit';
                    tenorInp.value = btn.getAttribute('data-tenor') || '0';
                    syncTenorVisibility();
                    window.openModal('supplierModal');
                });
            });

            if (shouldReopen) {
                syncTenorVisibility();
                window.openModal('supplierModal');
            }
        });
    </script>
@endpush
