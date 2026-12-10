<div class="card">
    <div class="panel-header">
        <div>
            <div class="panel-title">Daftar Satuan Baku</div>
            <div class="panel-sub">Dipakai pada pilihan satuan jual dan satuan beli di form obat.</div>
        </div>
    </div>

    <div class="panel-body flex flex-col gap-[0.9rem]">
        @if (($errors ?? null)?->has('nama_satuan'))
            <x-alert variant="danger" icon="alert">
                {{ $errors->first('nama_satuan') }}
            </x-alert>
        @endif

        <form method="POST" action="{{ route('barang.satuan.store') }}" class="flex gap-2 max-w-[420px]">
            @csrf
            <input
                type="text"
                name="nama_satuan"
                value="{{ old('nama_satuan') }}"
                class="input-field input-sm"
                maxlength="50"
                placeholder="Tambah satuan baru (mis. Ampul, Vial)..."
                required
            />
            <button type="submit" class="btn btn-primary btn-sm">+ Tambah</button>
        </form>

        <div class="flex flex-wrap gap-[0.45rem]">
            @forelse ($satuans as $satuan)
                <x-badge variant="secondary" style="font-size: 0.82rem; padding: 0.35rem 0.8rem;">
                    {{ $satuan->nama_satuan }}
                </x-badge>
            @empty
                <span class="text-[0.82rem] text-pharmacy-muted">Belum ada satuan baku yang tercatat.</span>
            @endforelse
        </div>
    </div>
</div>
