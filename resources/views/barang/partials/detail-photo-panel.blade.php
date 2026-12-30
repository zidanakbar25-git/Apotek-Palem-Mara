<div class="photo-box" data-drug-photo-box>
    <div class="photo-preview">
        <img
            src="{{ $fotoSrc ?? '' }}"
            alt="Foto {{ $barang->nama_barang }}"
            width="270"
            height="220"
            data-photo-preview-img
            class="{{ $fotoSrc ? '' : 'hidden' }}"
        />

        <div
            data-photo-placeholder
            class="{{ $fotoSrc ? 'hidden' : 'flex' }} flex-col items-center gap-[0.35rem]"
            style="color: var(--color-primary-ink);"
        >
            <div
                class="flex items-center justify-center rounded-xl border"
                style="width: 52px; height: 52px; background: rgba(255,255,255,0.85); border-color: var(--color-border);"
            >
                <x-icon :name="$placeholderIcon" :size="26" />
            </div>
            <div class="text-[0.74rem] font-bold uppercase tracking-[0.03em]">
                {{ $barang->bentuk_sediaan ?: 'Obat' }}
            </div>
            <div class="text-[0.7rem] text-pharmacy-muted">Belum ada foto</div>
        </div>
    </div>

    @if ($canCrudBarang)
        <div class="photo-actions">
            <form
                id="drugPhotoForm"
                method="POST"
                action="{{ route('barang.foto.upload', $barang) }}"
                enctype="multipart/form-data"
                data-drug-photo-form
                data-max-kb="{{ \App\Services\Barang\BarangPhotoService::MAX_SIZE_KB }}"
            >
                @csrf
                <label for="drugPhotoUpload" class="btn btn-primary btn-sm w-full cursor-pointer">
                    <x-icon name="camera" :size="15" />
                    <span>{{ $fotoSrc ? 'Ganti Foto Obat' : 'Tambah Foto Obat' }}</span>
                    <input
                        type="file"
                        id="drugPhotoUpload"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        data-drug-photo-input
                    />
                </label>
            </form>

            <div
                class="hidden text-[0.72rem] font-semibold text-center"
                style="color: var(--color-danger);"
                data-photo-client-error
                role="alert"
            ></div>

            @if ($fotoSrc)
                <form
                    method="POST"
                    action="{{ route('barang.foto.delete', $barang) }}"
                    onsubmit="return confirm('Hapus foto lokal untuk {{ addslashes($barang->nama_barang) }} dari katalog?')"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline btn-xs w-full" style="color: var(--color-danger);">
                        Hapus Foto
                    </button>
                </form>
            @endif

            <span class="form-hint text-center">Penyimpanan lokal: JPG, PNG, atau WebP (maks. 2 MB).</span>
        </div>
    @endif
</div>
