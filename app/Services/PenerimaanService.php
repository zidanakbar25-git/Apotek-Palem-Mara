<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DetailPenerimaan;
use App\Models\KartuStok;
use App\Models\Penerimaan;
use App\Models\RiwayatHarga;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenerimaanService
{
    public function __construct(
        protected PenerimaanCalculationService $calculator
    ) {}

    /**
     * Menyimpan penerimaan beserta detail, batch,
     * stok, dan kartu stok.
     */
    public function store(array $data, int $idUser): Penerimaan
    {
        return DB::transaction(function () use ($data, $idUser) {

            $tanggal = Carbon::parse($data['tanggal']);

            $totalPenerimaan = 0;
            $hasilDetail = [];

            /*
             * 1. Hitung seluruh item terlebih dahulu.
             * Harga dan jumlah dihitung ulang di backend.
             */
            foreach ($data['detail'] as $index => $item) {
                $barang = Barang::query()
                    ->where('id_barang', $item['id_barang'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $isiPerKemasan = (int) $barang->isi_per_kemasan;

                if ($isiPerKemasan < 1) {
                    throw ValidationException::withMessages([
                        "detail.$index.id_barang" => 'Isi per kemasan barang tidak valid.',
                    ]);
                }

                $rincian = $this->calculator->calculateItem(
                    (float) $item['harga_kemasan'],
                    (int) $item['jumlah_kemasan'],
                    (float) ($item['diskon_1'] ?? 0),
                    (float) ($item['diskon_2'] ?? 0),
                    (float) ($item['ppn'] ?? 0),
                    $isiPerKemasan
                );

                $totalPenerimaan += $rincian['subtotal'];

                $hasilDetail[] = [
                    'barang' => $barang,
                    'item' => $item,
                    'rincian' => $rincian,
                ];
            }

            /*
             * 2. Simpan header penerimaan.
             */
            $tenor = $data['jenis_sumber'] === 'Faktur Kredit'
                ? (int) ($data['tenor'] ?? 0)
                : 0;

            $tanggalJatuhTempo = null;

            if ($data['jenis_sumber'] === 'Faktur Kredit') {
                $tanggalJatuhTempo = $tanggal
                    ->copy()
                    ->addDays($tenor);
            } elseif ($data['jenis_sumber'] === 'COD') {
                $tanggalJatuhTempo = $tanggal->copy();
            }

            $penerimaan = Penerimaan::create([
                'no_penerimaan' => $data['no_penerimaan'],
                'no_faktur' => $data['no_faktur'],
                'id_supplier' => $data['id_supplier'],
                'id_user' => $idUser,
                'jenis_sumber' => $data['jenis_sumber'],
                'tanggal' => $tanggal,
                'tenor' => $tenor,
                'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                'total_penerimaan' => round($totalPenerimaan, 2),
                'total_retur' => 0,
            ]);

            /*
             * 3. Simpan detail, batch, dan kartu stok.
             */
            foreach ($hasilDetail as $detail) {
                $barang = $detail['barang'];
                $item = $detail['item'];
                $rincian = $detail['rincian'];

                $nomorBatch = trim($item['nomor_batch']);

                $tanggalKadaluarsa = Carbon::parse(
                    $item['tanggal_kadaluarsa']
                );

                /*
                 * Cari batch berdasarkan barang dan nomor batch.
                 */
                $batch = BatchBarang::query()
                    ->where('id_barang', $barang->id_barang)
                    ->where('nomor_batch', $nomorBatch)
                    ->lockForUpdate()
                    ->first();

                if ($batch) {
                    /*
                     * Nomor batch yang sama harus memiliki
                     * tanggal kedaluwarsa yang sama.
                     */
                    if (
                        $batch->tanggal_kadaluarsa->format('Y-m-d')
                        !== $tanggalKadaluarsa->format('Y-m-d')
                    ) {
                        throw ValidationException::withMessages([
                            'detail' => "Tanggal kedaluwarsa batch {$nomorBatch} "
                                .'tidak sesuai dengan batch yang sudah ada.',
                        ]);
                    }
                } else {
                    $batch = BatchBarang::create([
                        'id_barang' => $barang->id_barang,
                        'nomor_batch' => $nomorBatch,
                        'tanggal_kadaluarsa' => $tanggalKadaluarsa,
                        'stok' => 0,
                        'status_karantina' => false,
                    ]);
                }

                /*
                 * 4. Hitung stok dalam satuan jual.
                 */
                $jumlahMasuk = $rincian['total_satuan_jual'];

                $stokSebelum = (int) $batch->stok;
                $stokSesudah = $stokSebelum + $jumlahMasuk;

                $batch->update([
                    'stok' => $stokSesudah,
                ]);

                /*
                 * 5. Simpan detail penerimaan.
                 */
                DetailPenerimaan::create([
                    'id_penerimaan' => $penerimaan->id_penerimaan,
                    'id_barang' => $barang->id_barang,
                    'id_batch_barang' => $batch->id_batch_barang,
                    'jumlah_kemasan' => $item['jumlah_kemasan'],
                    'harga_kemasan' => $item['harga_kemasan'],
                    'diskon_1' => $item['diskon_1'] ?? 0,
                    'diskon_2' => $item['diskon_2'] ?? 0,
                    'ppn' => $item['ppn'] ?? 0,
                    'harga_beli_satuan' => $rincian['harga_beli_satuan'],
                    'subtotal' => $rincian['subtotal'],
                ]);

                /*
                 * 6. Catat mutasi pada kartu stok.
                 */
                KartuStok::create([
                    'id_barang' => $barang->id_barang,
                    'id_batch_barang' => $batch->id_batch_barang,
                    'id_user' => $idUser,
                    'tanggal' => $tanggal,
                    'jenis_mutasi' => 'Barang Masuk',
                    'no_referensi' => $data['no_faktur'],
                    'keterangan' => 'Penerimaan barang dari supplier',
                    'qty_masuk' => $jumlahMasuk,
                    'qty_keluar' => 0,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                ]);

                /*
                * 7. Perbarui harga beli terakhir dan catat riwayatnya.
                */
                $hargaLama = (float) $barang->harga_beli;
                $hargaBaru = (float) $rincian['harga_beli_satuan'];

                if (round($hargaLama, 2) !== round($hargaBaru, 2)) {
                    RiwayatHarga::create([
                        'id_barang' => $barang->id_barang,
                        'id_user' => $idUser,
                        'jenis_harga' => 'Harga Beli',
                        'referensi' => $penerimaan->no_penerimaan,
                        'harga_lama' => $hargaLama,
                        'harga_baru' => $hargaBaru,
                        'tanggal_perubahan' => $tanggal,
                    ]);

                    $barang->update([
                        'harga_beli' => $hargaBaru,
                    ]);

                    $actor = User::query()->find($idUser);
                    $oldFormatted = 'Rp '.number_format((int) round($hargaLama), 0, ',', '.');
                    $newFormatted = 'Rp '.number_format((int) round($hargaBaru), 0, ',', '.');

                    ActivityLog::create([
                        'id_user' => $idUser,
                        'tanggal' => $tanggal,
                        'role_snapshot' => (string) ($actor?->role ?? 'Petugas'),
                        'aktivitas' => ActivityLog::AKTIVITAS_HARGA_BELI,
                        'referensi' => $penerimaan->no_faktur,
                        'keterangan' => "{$barang->nama_barang}: {$oldFormatted} -> {$newFormatted} (Barang Masuk {$penerimaan->no_faktur})",
                    ]);
                }
            }

            return $penerimaan->load([
                'supplier',
                'user',
                'detailPenerimaan.barang',
                'detailPenerimaan.batchBarang',
            ]);
        });
    }
}
