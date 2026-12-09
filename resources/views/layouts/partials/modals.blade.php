{{-- Modal Ganti Kata Sandi Petugas --}}
<x-modal id="changePasswordModal" title="Ganti Kata Sandi Saya" maxWidth="440px">
    <form method="POST" action="{{ route('password.change') }}" class="flex flex-col gap-3">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="current_password">Kata Sandi Lama</label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                class="input-field"
                autocomplete="current-password"
                required
            />
        </div>

        <div class="form-group">
            <label for="new_password">Kata Sandi Baru</label>
            <input
                type="password"
                id="new_password"
                name="new_password"
                class="input-field"
                minlength="4"
                autocomplete="new-password"
                required
            />
            <span class="form-hint">Minimal 4 karakter.</span>
        </div>

        <div class="form-group">
            <label for="new_password_confirmation">Konfirmasi Kata Sandi Baru</label>
            <input
                type="password"
                id="new_password_confirmation"
                name="new_password_confirmation"
                class="input-field"
                minlength="4"
                autocomplete="new-password"
                required
            />
        </div>

        <div class="flex justify-end gap-2 pt-1">
            <button type="button" class="btn btn-outline btn-sm" data-close-modal="changePasswordModal">
                Batal
            </button>
            <button type="submit" class="btn btn-primary btn-sm">
                Simpan Sandi
            </button>
        </div>
    </form>
</x-modal>

{{-- Reusable Generic App Modal (untuk modul interaktif) --}}
<div class="modal-backdrop" id="appModal" role="dialog" aria-modal="true" aria-labelledby="appModalTitle">
    <div class="card modal-card" id="appModalCard">
        <div class="flex items-center justify-between gap-2">
            <h2 id="appModalTitle" class="text-[1.03rem] font-extrabold text-pharmacy-text">Judul Modal</h2>
            <button type="button" class="btn btn-outline btn-xs" data-close-modal="appModal" aria-label="Tutup modal">
                <x-icon name="x" :size="15" />
            </button>
        </div>
        <div id="appModalBody"></div>
    </div>
</div>

{{-- Reusable Receipt Modal (Struk Transaksi POS) --}}
<div class="modal-backdrop" id="receiptModal" role="dialog" aria-modal="true" aria-labelledby="receiptModalTitle">
    <div class="card modal-card" style="max-width: 420px;">
        <div class="flex items-center justify-between gap-2">
            <h2 id="receiptModalTitle" class="text-[1.02rem] font-extrabold text-pharmacy-primary-ink">
                Struk Transaksi
            </h2>
            <button type="button" class="btn btn-outline btn-xs" data-close-modal="receiptModal" aria-label="Tutup struk transaksi">
                <x-icon name="x" :size="15" />
            </button>
        </div>
        <div class="receipt-box" id="receiptContent"></div>
        <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-outline btn-sm" data-close-modal="receiptModal">
                Tutup
            </button>
            <button type="button" class="btn btn-primary btn-sm" id="printReceiptBtn">
                <x-icon name="print" :size="15" />
                Cetak Struk
            </button>
        </div>
    </div>
</div>
