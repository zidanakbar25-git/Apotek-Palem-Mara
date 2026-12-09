<?php

namespace Database\Seeders;

use App\Models\KartuStok;
use Illuminate\Database\Seeder;

class KartuStokSeeder extends Seeder
{
    public function run(): void
    {
        $kartus = [
            [
                'id_barang' => 3,
                'id_batch_barang' => 5,
                'id_user' => 3,
                'tanggal' => '2026-11-28 10:15:00',
                'jenis_mutasi' => 'Barang Masuk',
                'no_referensi' => 'FKT-KF-1188',
                'keterangan' => 'Penerimaan Batch ACT-2601 (ED Jan 2027)',
                'qty_masuk' => 10,
                'qty_keluar' => 0,
                'stok_sebelum' => 0,
                'stok_sesudah' => 10,
            ],
            [
                'id_barang' => 3,
                'id_batch_barang' => 5,
                'id_user' => 2,
                'tanggal' => '2026-11-29 09:30:00',
                'jenis_mutasi' => 'Retur Supplier',
                'no_referensi' => 'FKT-KF-1188',
                'keterangan' => 'Retur 1 botol segel rusak ke PT Kimia Farma Trading',
                'qty_masuk' => 0,
                'qty_keluar' => 1,
                'stok_sebelum' => 10,
                'stok_sesudah' => 9,
            ],
            [
                'id_barang' => 5,
                'id_batch_barang' => 7,
                'id_user' => 3,
                'tanggal' => '2026-12-02 11:00:00',
                'jenis_mutasi' => 'Barang Masuk',
                'no_referensi' => 'FKT-AA-0412',
                'keterangan' => 'Penerimaan COD Batch OMR-2602',
                'qty_masuk' => 8,
                'qty_keluar' => 0,
                'stok_sebelum' => 0,
                'stok_sesudah' => 8,
            ],
            [
                'id_barang' => 4,
                'id_batch_barang' => 6,
                'id_user' => 4,
                'tanggal' => '2026-12-03 16:20:00',
                'jenis_mutasi' => 'Penjualan',
                'no_referensi' => 'TRX-261203-002',
                'keterangan' => 'FEFO Batch MHP-2604',
                'qty_masuk' => 0,
                'qty_keluar' => 2,
                'stok_sebelum' => 14,
                'stok_sesudah' => 12,
            ],
            [
                'id_barang' => 3,
                'id_batch_barang' => 5,
                'id_user' => 2,
                'tanggal' => '2026-12-04 10:40:00',
                'jenis_mutasi' => 'Penjualan',
                'no_referensi' => 'TRX-261204-002',
                'keterangan' => 'FEFO Batch ACT-2601',
                'qty_masuk' => 0,
                'qty_keluar' => 3,
                'stok_sebelum' => 9,
                'stok_sesudah' => 6,
            ],
            [
                'id_barang' => 1,
                'id_batch_barang' => 1,
                'id_user' => 4,
                'tanggal' => '2026-12-05 09:15:00',
                'jenis_mutasi' => 'Penjualan',
                'no_referensi' => 'TRX-261205-001',
                'keterangan' => 'FEFO Batch PCM-2601',
                'qty_masuk' => 0,
                'qty_keluar' => 3,
                'stok_sebelum' => 24,
                'stok_sesudah' => 21,
            ],
            [
                'id_barang' => 1,
                'id_batch_barang' => 1,
                'id_user' => 2,
                'tanggal' => '2026-12-05 11:20:00',
                'jenis_mutasi' => 'Retur Penjualan',
                'no_referensi' => 'TRX-261205-001',
                'keterangan' => 'Pengembalian 1 strip ke Batch PCM-2601 (kemasan utuh)',
                'qty_masuk' => 1,
                'qty_keluar' => 0,
                'stok_sebelum' => 21,
                'stok_sesudah' => 22,
            ],
        ];

        foreach ($kartus as $kartu) {
            KartuStok::create($kartu);
        }
    }
}
