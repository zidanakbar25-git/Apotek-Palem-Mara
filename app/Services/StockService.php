<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DaftarBelanja;
use App\Models\KartuStok;
use App\Models\User;
use App\Services\Audit\StockAdjustmentLoggerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    public function __construct(
        private readonly ?StockAdjustmentLoggerService $adjustmentLogger = null,
    ) {}

    /**
     * Tambah stok pada batch tertentu (buat batch baru jika belum ada) dan tulis kartu stok.
     */
    public function increase(
        Barang $barang,
        string $nomorBatch,
        Carbon|string $tanggalKadaluarsa,
        int $qty,
        string $jenisMutasi,
        string $noReferensi,
        int $userId,
        ?string $keterangan = null,
    ): BatchBarang {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah penambahan stok harus lebih dari 0.');
        }

        $expiryDate = $tanggalKadaluarsa instanceof Carbon
            ? $tanggalKadaluarsa->copy()->endOfMonth()->toDateString()
            : Carbon::parse($tanggalKadaluarsa, 'Asia/Jakarta')->endOfMonth()->toDateString();

        return DB::transaction(function () use (
            $barang,
            $nomorBatch,
            $expiryDate,
            $qty,
            $jenisMutasi,
            $noReferensi,
            $userId,
            $keterangan,
        ): BatchBarang {
            $batch = BatchBarang::query()
                ->where('id_barang', $barang->id_barang)
                ->where('nomor_batch', trim($nomorBatch))
                ->lockForUpdate()
                ->first();

            if ($batch === null) {
                $batch = BatchBarang::create([
                    'id_barang' => $barang->id_barang,
                    'nomor_batch' => trim($nomorBatch),
                    'tanggal_kadaluarsa' => $expiryDate,
                    'stok' => 0,
                    'status_karantina' => false,
                ]);
            }

            $stokSebelum = (int) $batch->stok;
            $stokSesudah = $stokSebelum + $qty;

            $batch->update([
                'stok' => $stokSesudah,
                'tanggal_kadaluarsa' => $expiryDate,
            ]);

            $this->recordLedger(
                barangId: $barang->id_barang,
                batchId: $batch->id_batch_barang,
                userId: $userId,
                jenisMutasi: $jenisMutasi,
                noReferensi: $noReferensi,
                qtyMasuk: $qty,
                qtyKeluar: 0,
                stokSebelum: $stokSebelum,
                stokSesudah: $stokSesudah,
                keterangan: $keterangan,
            );

            return $batch->fresh();
        });
    }

    /**
     * Kurangi stok barang secara FEFO (kedaluwarsa terdekat lebih dulu), kecualikan batch ED/karantina.
     *
     * @return list<array{batch: BatchBarang, qty: int}>
     */
    public function decrease(
        Barang $barang,
        int $qty,
        string $jenisMutasi,
        string $noReferensi,
        int $userId,
        ?string $keterangan = null,
    ): array {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah pengurangan stok harus lebih dari 0.');
        }

        return DB::transaction(function () use (
            $barang,
            $qty,
            $jenisMutasi,
            $noReferensi,
            $userId,
            $keterangan,
        ): array {
            $batches = BatchBarang::query()
                ->where('id_barang', $barang->id_barang)
                ->active()
                ->orderBy('tanggal_kadaluarsa')
                ->orderBy('id_batch_barang')
                ->lockForUpdate()
                ->get();

            $available = (int) $batches->sum('stok');
            if ($available < $qty) {
                throw new InsufficientStockException(
                    "Stok {$barang->nama_barang} tidak mencukupi (tersedia: {$available}, diminta: {$qty})."
                );
            }

            $remaining = $qty;
            $allocations = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $stokSebelum = (int) $batch->stok;
                if ($stokSebelum <= 0) {
                    continue;
                }

                $take = min($stokSebelum, $remaining);
                $stokSesudah = $stokSebelum - $take;

                $batch->update(['stok' => $stokSesudah]);

                $this->recordLedger(
                    barangId: $barang->id_barang,
                    batchId: $batch->id_batch_barang,
                    userId: $userId,
                    jenisMutasi: $jenisMutasi,
                    noReferensi: $noReferensi,
                    qtyMasuk: 0,
                    qtyKeluar: $take,
                    stokSebelum: $stokSebelum,
                    stokSesudah: $stokSesudah,
                    keterangan: $keterangan ?? "FEFO Batch {$batch->nomor_batch}",
                );

                $allocations[] = [
                    'batch' => $batch->fresh(),
                    'qty' => $take,
                ];

                $remaining -= $take;
            }

            return $allocations;
        });
    }

    /**
     * Sesuaikan stok batch menjadi nilai fisik baru (Stock Opname).
     */
    public function adjust(
        BatchBarang $batch,
        int $newStok,
        string $noReferensi,
        int $userId,
        string $alasan,
    ): KartuStok {
        if ($newStok < 0) {
            throw new InvalidArgumentException('Stok hasil penyesuaian tidak boleh negatif.');
        }

        return DB::transaction(function () use ($batch, $newStok, $noReferensi, $userId, $alasan): KartuStok {
            /** @var BatchBarang $locked */
            $locked = BatchBarang::query()
                ->where('id_batch_barang', $batch->id_batch_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $stokSebelum = (int) $locked->stok;
            $diff = $newStok - $stokSebelum;

            $locked->update(['stok' => $newStok]);

            return $this->recordLedger(
                barangId: $locked->id_barang,
                batchId: $locked->id_batch_barang,
                userId: $userId,
                jenisMutasi: 'Opname',
                noReferensi: $noReferensi,
                qtyMasuk: $diff > 0 ? $diff : 0,
                qtyKeluar: $diff < 0 ? abs($diff) : 0,
                stokSebelum: $stokSebelum,
                stokSesudah: $newStok,
                keterangan: $alasan,
            );
        });
    }

    /**
     * Kembalikan stok ke batch asal (pembatalan atau retur penjualan).
     */
    public function restore(
        BatchBarang $batch,
        int $qty,
        string $jenisMutasi,
        string $noReferensi,
        int $userId,
        ?string $keterangan = null,
    ): KartuStok {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah pengembalian stok harus lebih dari 0.');
        }

        return DB::transaction(function () use ($batch, $qty, $jenisMutasi, $noReferensi, $userId, $keterangan): KartuStok {
            /** @var BatchBarang $locked */
            $locked = BatchBarang::query()
                ->where('id_batch_barang', $batch->id_batch_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $stokSebelum = (int) $locked->stok;
            $stokSesudah = $stokSebelum + $qty;

            $locked->update(['stok' => $stokSesudah]);

            return $this->recordLedger(
                barangId: $locked->id_barang,
                batchId: $locked->id_batch_barang,
                userId: $userId,
                jenisMutasi: $jenisMutasi,
                noReferensi: $noReferensi,
                qtyMasuk: $qty,
                qtyKeluar: 0,
                stokSebelum: $stokSebelum,
                stokSesudah: $stokSesudah,
                keterangan: $keterangan,
            );
        });
    }

    /**
     * Keluarkan batch kedaluwarsa (FR-130): stok menjadi 0, karantina aktif, dan tulis kartu stok.
     */
    public function quarantineExpired(
        BatchBarang $batch,
        int $userId,
        string $alasan,
        ?string $noReferensi = null,
    ): KartuStok {
        return DB::transaction(function () use ($batch, $userId, $alasan, $noReferensi): KartuStok {
            /** @var BatchBarang $locked */
            $locked = BatchBarang::query()
                ->where('id_batch_barang', $batch->id_batch_barang)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->stok <= 0) {
                throw new InvalidArgumentException('Batch ini sudah tidak memiliki sisa stok.');
            }

            if (! $locked->isExpired() && ! $locked->status_karantina) {
                throw new InvalidArgumentException('Hanya batch yang sudah kedaluwarsa yang dapat dikeluarkan.');
            }

            $stokSebelum = (int) $locked->stok;
            $ref = $noReferensi ?: 'ED-'.Carbon::now('Asia/Jakarta')->format('Ymd').'-'.$locked->id_batch_barang;

            $locked->update([
                'stok' => 0,
                'status_karantina' => true,
            ]);

            $kartu = $this->recordLedger(
                barangId: $locked->id_barang,
                batchId: $locked->id_batch_barang,
                userId: $userId,
                jenisMutasi: 'Karantina ED',
                noReferensi: $ref,
                qtyMasuk: 0,
                qtyKeluar: $stokSebelum,
                stokSebelum: $stokSebelum,
                stokSesudah: 0,
                keterangan: $alasan,
            );

            $barang = $locked->barang()->with('satuanJual')->first();
            $actor = User::query()->find($userId);

            if ($barang !== null && $actor !== null) {
                $logger = $this->adjustmentLogger ?? app(StockAdjustmentLoggerService::class);
                $logger->record(
                    barang: $barang,
                    user: $actor,
                    selisihQty: -$stokSebelum,
                    alasan: $alasan,
                    referensi: $ref,
                    sumberPenyesuaian: StockAdjustmentLoggerService::SUMBER_KARANTINA_ED,
                    batch: $locked,
                    tanggal: $kartu->tanggal,
                );
            }

            $masihAdaEd = BatchBarang::query()
                ->where('id_barang', $locked->id_barang)
                ->expiredWithStock()
                ->exists();

            if (! $masihAdaEd) {
                DaftarBelanja::query()
                    ->where('id_barang', $locked->id_barang)
                    ->where('pemicu', 'Kedaluwarsa')
                    ->where('status', 'Perlu Dipesan')
                    ->delete();

                if ($barang !== null && $barang->activeStock() > (int) $barang->stok_minimum) {
                    DaftarBelanja::query()
                        ->where('id_barang', $locked->id_barang)
                        ->where('status', 'Perlu Dipesan')
                        ->delete();
                }
            }

            return $kartu;
        });
    }

    protected function recordLedger(
        int $barangId,
        int $batchId,
        int $userId,
        string $jenisMutasi,
        string $noReferensi,
        int $qtyMasuk,
        int $qtyKeluar,
        int $stokSebelum,
        int $stokSesudah,
        ?string $keterangan = null,
    ): KartuStok {
        return KartuStok::create([
            'id_barang' => $barangId,
            'id_batch_barang' => $batchId,
            'id_user' => $userId,
            'tanggal' => Carbon::now('Asia/Jakarta'),
            'jenis_mutasi' => $jenisMutasi,
            'no_referensi' => $noReferensi,
            'keterangan' => $keterangan,
            'qty_masuk' => $qtyMasuk,
            'qty_keluar' => $qtyKeluar,
            'stok_sebelum' => $stokSebelum,
            'stok_sesudah' => $stokSesudah,
        ]);
    }
}
