<?php

namespace App\View\Components\Harga;

use App\Models\Barang;
use App\Models\RiwayatHarga;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

class Riwayat extends Component
{
    /** @var Collection<int, RiwayatHarga> */
    public Collection $records;

    public string $satuanJual;

    public function __construct(
        public Barang $barang,
        public int $limit = 20,
    ) {
        if (! $this->barang->relationLoaded('satuanJual') && $this->barang->exists) {
            $this->barang->loadMissing('satuanJual');
        }
        $this->satuanJual = (string) ($this->barang->satuanJual?->nama_satuan ?? 'Satuan');

        if ($this->barang->relationLoaded('riwayatHarga')) {
            /** @var Collection<int, RiwayatHarga> $loaded */
            $loaded = new Collection($this->barang->riwayatHarga->take(max(1, $this->limit))->all());
            $this->records = $loaded;

            return;
        }

        if (! $this->barang->exists) {
            $this->records = new Collection;

            return;
        }

        $this->records = $this->barang->riwayatHarga()
            ->with('user')
            ->latest('tanggal_perubahan')
            ->latest('id_riwayat_harga')
            ->limit(max(1, $this->limit))
            ->get();
    }

    public function render(): View
    {
        return view('components.harga.riwayat');
    }
}
