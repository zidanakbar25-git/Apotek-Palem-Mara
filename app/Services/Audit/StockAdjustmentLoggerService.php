<?php

namespace App\Services\Audit;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\KartuStok;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockAdjustmentLoggerService
{
    public const SUMBER_OPNAME = 'Opname';

    public const SUMBER_KOREKSI = 'Koreksi';

    public const SUMBER_KARANTINA_ED = 'Karantina ED';

    /** @var list<string> */
    public const ALLOWED_MUTASI_PENYESUAIAN = [
        'Opname',
        'Karantina ED',
        'Barang Masuk',
        'Retur Supplier',
        'Retur Penjualan',
        'Pembatalan',
    ];

    /**
     * Catat penyesuaian stok (opname, karantina ED, maupun koreksi) ke activity_log (APM-280 / FR-113).
     * Mengembalikan null apabila selisih jumlah bernilai 0 (tidak terjadi perubahan stok).
     */
    public function record(
        Barang $barang,
        User $user,
        int $selisihQty,
        string $alasan,
        string $referensi,
        string $sumberPenyesuaian = self::SUMBER_OPNAME,
        ?BatchBarang $batch = null,
        ?string $satuanLabel = null,
        ?CarbonInterface $tanggal = null,
    ): ?ActivityLog {
        $this->validateInput($alasan, $referensi, $sumberPenyesuaian);

        if ($selisihQty === 0) {
            return null;
        }

        $cleanReason = trim($alasan);
        $cleanRef = trim($referensi);
        $cleanSource = trim($sumberPenyesuaian);
        $timestamp = $tanggal ?? now();

        $resolvedUnit = $this->resolveUnitLabel($barang, $satuanLabel);
        $detail = $this->buildKeterangan(
            barang: $barang,
            selisihQty: $selisihQty,
            alasan: $cleanReason,
            sumberPenyesuaian: $cleanSource,
            batch: $batch,
            satuanLabel: $resolvedUnit,
        );

        return DB::transaction(function () use (
            $user,
            $timestamp,
            $cleanRef,
            $detail
        ): ActivityLog {
            return ActivityLog::create([
                'id_user' => $user->id_user,
                'tanggal' => $timestamp,
                'role_snapshot' => (string) $user->role,
                'aktivitas' => ActivityLog::AKTIVITAS_PENYESUAIAN_STOK,
                'referensi' => $cleanRef,
                'keterangan' => $detail,
            ]);
        });
    }

    /**
     * Lakukan penyesuaian stok batch, pencatatan kartu_stok, dan pencatatan activity_log
     * secara atomik dalam satu transaksi database (FR-057, FR-058, FR-113, NFR-05, BR-07).
     *
     * @return array{
     *     batch: BatchBarang,
     *     kartu_stok: ?KartuStok,
     *     activity_log: ?ActivityLog
     * }
     */
    public function adjustBatchAndLog(
        Barang $barang,
        BatchBarang $batch,
        User $user,
        int $selisihQty,
        string $alasan,
        string $referensi,
        string $jenisMutasi = 'Opname',
        ?string $sumberPenyesuaian = null,
        ?CarbonInterface $tanggal = null,
    ): array {
        $sourceLabel = $sumberPenyesuaian !== null && trim($sumberPenyesuaian) !== ''
            ? trim($sumberPenyesuaian)
            : $jenisMutasi;

        $this->validateInput($alasan, $referensi, $sourceLabel);

        if (! in_array($jenisMutasi, self::ALLOWED_MUTASI_PENYESUAIAN, true)) {
            throw new InvalidArgumentException('Jenis mutasi kartu stok tidak valid untuk penyesuaian stok.');
        }

        if ((int) $batch->id_barang !== (int) $barang->id_barang) {
            throw new InvalidArgumentException('Batch barang tidak sesuai dengan data barang yang disesuaikan.');
        }

        if ($selisihQty === 0) {
            return [
                'batch' => $batch,
                'kartu_stok' => null,
                'activity_log' => null,
            ];
        }

        $stokSebelum = (int) $batch->stok;
        $stokSesudah = $stokSebelum + $selisihQty;

        if ($stokSesudah < 0) {
            throw new InvalidArgumentException('Penyesuaian ditolak karena menyebabkan stok batch bernilai negatif.');
        }

        $cleanReason = trim($alasan);
        $cleanRef = trim($referensi);
        $timestamp = $tanggal ?? now();

        return DB::transaction(function () use (
            $barang,
            $batch,
            $user,
            $selisihQty,
            $stokSebelum,
            $stokSesudah,
            $cleanReason,
            $cleanRef,
            $jenisMutasi,
            $sourceLabel,
            $timestamp
        ): array {
            $updatePayload = ['stok' => $stokSesudah];
            if ($jenisMutasi === self::SUMBER_KARANTINA_ED) {
                $updatePayload['status_karantina'] = true;
            }

            $batch->update($updatePayload);

            $kartuStok = KartuStok::create([
                'id_barang' => $barang->id_barang,
                'id_batch_barang' => $batch->id_batch_barang,
                'id_user' => $user->id_user,
                'tanggal' => $timestamp,
                'jenis_mutasi' => $jenisMutasi,
                'no_referensi' => $cleanRef,
                'keterangan' => "{$sourceLabel}: {$cleanReason}",
                'qty_masuk' => $selisihQty > 0 ? $selisihQty : 0,
                'qty_keluar' => $selisihQty < 0 ? abs($selisihQty) : 0,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
            ]);

            $activityLog = $this->record(
                barang: $barang,
                user: $user,
                selisihQty: $selisihQty,
                alasan: $cleanReason,
                referensi: $cleanRef,
                sumberPenyesuaian: $sourceLabel,
                batch: $batch,
                tanggal: $timestamp,
            );

            return [
                'batch' => $batch->refresh(),
                'kartu_stok' => $kartuStok,
                'activity_log' => $activityLog,
            ];
        });
    }

    /**
     * Susun teks detail penyesuaian stok yang konsisten dengan tampilan Audit Log.
     */
    public function buildKeterangan(
        Barang $barang,
        int $selisihQty,
        string $alasan,
        string $sumberPenyesuaian,
        ?BatchBarang $batch = null,
        ?string $satuanLabel = null,
    ): string {
        $signedDelta = ($selisihQty > 0 ? '+' : '').$selisihQty;
        $unitSuffix = $satuanLabel !== null && $satuanLabel !== ''
            ? ' '.mb_strtolower($satuanLabel)
            : '';
        $batchSegment = $batch !== null && trim((string) $batch->nomor_batch) !== ''
            ? ' Batch '.trim((string) $batch->nomor_batch)
            : '';

        return sprintf(
            '%s: %s%s selisih %s%s (%s)',
            trim($sumberPenyesuaian),
            $barang->nama_barang,
            $batchSegment,
            $signedDelta,
            $unitSuffix,
            trim($alasan),
        );
    }

    /**
     * Validasi parameter wajib pencatatan penyesuaian stok (FR-113).
     */
    protected function validateInput(string $alasan, string $referensi, string $sumberPenyesuaian): void
    {
        if (trim($alasan) === '') {
            throw new InvalidArgumentException('Alasan penyesuaian stok wajib diisi.');
        }

        $cleanRef = trim($referensi);
        if ($cleanRef === '') {
            throw new InvalidArgumentException('Referensi penyesuaian stok wajib diisi.');
        }

        if (mb_strlen($cleanRef) > 60) {
            throw new InvalidArgumentException('Referensi penyesuaian stok maksimal 60 karakter.');
        }

        if (trim($sumberPenyesuaian) === '') {
            throw new InvalidArgumentException('Sumber penyesuaian stok wajib diisi.');
        }
    }

    /**
     * Ambil nama satuan jual barang jika label satuan tidak diberikan secara eksplisit.
     */
    protected function resolveUnitLabel(Barang $barang, ?string $satuanLabel): string
    {
        if ($satuanLabel !== null && trim($satuanLabel) !== '') {
            return trim($satuanLabel);
        }

        if ($barang->relationLoaded('satuanJual') && $barang->satuanJual !== null) {
            return (string) $barang->satuanJual->nama_satuan;
        }

        if ($barang->id_satuan_jual !== null && $barang->exists) {
            return (string) ($barang->satuanJual?->nama_satuan ?? '');
        }

        return '';
    }
}
