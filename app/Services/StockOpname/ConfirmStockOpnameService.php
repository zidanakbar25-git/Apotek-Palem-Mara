<?php

namespace App\Services\StockOpname;

use App\Models\ActivityLog;
use App\Models\BatchBarang;
use App\Models\DetailStockOpname;
use App\Models\KartuStok;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\Audit\StockAdjustmentLoggerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ConfirmStockOpnameService
{
    public function __construct(
        private readonly ?StockAdjustmentLoggerService $adjustmentLogger = null,
    ) {}

    /**
     * Validasi alasan selisih, kunci sesi menjadi Final, sesuaikan stok batch (Opsi A: delta),
     * serta catat kartu stok dan activity log dalam satu transaksi atomik.
     *
     * @param  ?array<int|string, array{stok_fisik: int|string, alasan?: ?string}>  $items
     * @return array{
     *     stock_opname: StockOpname,
     *     adjusted_batches: int,
     *     kartu_stok_count: int,
     *     activity_log_count: int
     * }
     *
     * @throws ValidationException
     */
    public function execute(StockOpname $stockOpname, User $user, ?array $items = null): array
    {
        return DB::transaction(function () use ($stockOpname, $user, $items): array {
            /** @var StockOpname $lockedOpname */
            $lockedOpname = StockOpname::query()
                ->whereKey($stockOpname->id_stock_opname)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'Draf') {
                throw new InvalidArgumentException('Sesi stock opname ini sudah berstatus Final.');
            }

            $details = DetailStockOpname::query()
                ->where('id_stock_opname', $lockedOpname->id_stock_opname)
                ->with(['batchBarang.barang.satuanJual'])
                ->orderBy('id_detail_opname')
                ->get();

            if ($details->isEmpty()) {
                throw new InvalidArgumentException('Sesi stock opname tidak memiliki item untuk dikonfirmasi.');
            }

            // Jika pengguna mengirimkan perubahan terbaru bersama klik Validasi Final, terapkan dulu sebelum validasi alasan.
            if ($items !== null && $items !== []) {
                foreach ($details as $detail) {
                    $key = $detail->id_detail_opname;
                    if (! array_key_exists($key, $items) && ! array_key_exists((string) $key, $items)) {
                        continue;
                    }

                    $row = $items[$key] ?? $items[(string) $key];
                    $stokFisik = max(0, (int) $row['stok_fisik']);
                    $alasanTrimmed = trim((string) ($row['alasan'] ?? ''));

                    $detail->stok_fisik = $stokFisik;
                    $detail->selisih = $stokFisik - (int) $detail->stok_sistem;
                    $detail->alasan = $alasanTrimmed !== '' ? $alasanTrimmed : null;
                    $detail->save();
                }
            }

            // #83: Wajib isi alasan untuk setiap baris dengan selisih != 0
            $missingReasonErrors = [];
            $missingLabels = [];

            foreach ($details as $detail) {
                $selisih = (int) $detail->stok_fisik - (int) $detail->stok_sistem;
                if ($detail->selisih !== $selisih) {
                    $detail->selisih = $selisih;
                    $detail->save();
                }

                if ($selisih !== 0 && trim((string) ($detail->alasan ?? '')) === '') {
                    $barangNama = $detail->batchBarang?->barang?->nama_barang ?? "Batch #{$detail->id_batch_barang}";
                    $nomorBatch = $detail->batchBarang?->nomor_batch ?? '-';
                    $label = "{$barangNama} (Batch {$nomorBatch})";
                    $missingLabels[] = $label;
                    $missingReasonErrors["items.{$detail->id_detail_opname}.alasan"] = "Alasan selisih untuk {$label} wajib diisi sebelum konfirmasi final.";
                }
            }

            if ($missingReasonErrors !== []) {
                $preview = implode(', ', array_slice($missingLabels, 0, 3));
                $extraCount = count($missingLabels) - 3;
                $suffix = $extraCount > 0 ? " dan {$extraCount} batch lainnya" : '';
                $missingReasonErrors['opname'] = "Alasan selisih wajib diisi untuk: {$preview}{$suffix}.";

                throw ValidationException::withMessages($missingReasonErrors);
            }

            // #84: Penyesuaian stok (Opsi A: delta max(0, stok_terkini + selisih)), Kartu Stok, dan Activity Log
            $confirmedAt = now();
            $adjustedBatches = 0;
            $kartuStokCount = 0;
            $activityLogCount = 0;

            foreach ($details as $detail) {
                $selisih = (int) $detail->selisih;
                if ($selisih === 0) {
                    continue;
                }

                /** @var BatchBarang $batch */
                $batch = BatchBarang::query()
                    ->whereKey($detail->id_batch_barang)
                    ->lockForUpdate()
                    ->firstOrFail();

                $barang = $detail->batchBarang?->barang;
                $namaBarang = $barang?->nama_barang ?? "Barang #{$batch->id_barang}";
                $satuan = strtolower((string) ($barang?->satuanJual?->nama_satuan ?? 'unit'));

                $stokSebelum = (int) $batch->stok;
                $stokSesudah = max(0, $stokSebelum + $selisih);
                $actualDelta = $stokSesudah - $stokSebelum;

                $batch->stok = $stokSesudah;
                $batch->save();
                $adjustedBatches++;

                $alasanText = trim((string) $detail->alasan);

                KartuStok::create([
                    'id_barang' => $batch->id_barang,
                    'id_batch_barang' => $batch->id_batch_barang,
                    'id_user' => $user->id_user,
                    'tanggal' => $confirmedAt,
                    'jenis_mutasi' => 'Opname',
                    'no_referensi' => $lockedOpname->periode,
                    'keterangan' => "Validasi Final Opname ({$lockedOpname->label}): {$alasanText}",
                    'qty_masuk' => $actualDelta > 0 ? $actualDelta : 0,
                    'qty_keluar' => $actualDelta < 0 ? abs($actualDelta) : 0,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                ]);
                $kartuStokCount++;

                if ($barang !== null) {
                    $logger = $this->adjustmentLogger ?? app(StockAdjustmentLoggerService::class);
                    $logger->record(
                        barang: $barang,
                        user: $user,
                        selisihQty: $selisih,
                        alasan: $alasanText,
                        referensi: $lockedOpname->periode,
                        sumberPenyesuaian: "Validasi Final {$lockedOpname->label}",
                        batch: $batch,
                        tanggal: $confirmedAt,
                    );
                } else {
                    $signedDiff = $selisih > 0 ? "+{$selisih}" : (string) $selisih;
                    ActivityLog::create([
                        'id_user' => $user->id_user,
                        'tanggal' => $confirmedAt,
                        'role_snapshot' => $user->role,
                        'aktivitas' => ActivityLog::AKTIVITAS_PENYESUAIAN_STOK,
                        'referensi' => $lockedOpname->periode,
                        'keterangan' => "Validasi Final {$lockedOpname->label}: {$namaBarang} Batch {$batch->nomor_batch} selisih {$signedDiff} {$satuan} ({$alasanText})",
                    ]);
                }
                $activityLogCount++;
            }

            if ($activityLogCount === 0) {
                ActivityLog::create([
                    'id_user' => $user->id_user,
                    'tanggal' => $confirmedAt,
                    'role_snapshot' => $user->role,
                    'aktivitas' => ActivityLog::AKTIVITAS_PENYESUAIAN_STOK,
                    'referensi' => $lockedOpname->periode,
                    'keterangan' => "Validasi Final {$lockedOpname->label} ({$lockedOpname->cakupan}): tidak ada selisih stok.",
                ]);
                $activityLogCount++;
            }

            $lockedOpname->status = 'Final';
            $lockedOpname->tanggal_konfirmasi = $confirmedAt;
            $lockedOpname->id_user_validasi = $user->id_user;
            $lockedOpname->save();

            return [
                'stock_opname' => $lockedOpname->fresh(['userDraf', 'userValidasi']),
                'adjusted_batches' => $adjustedBatches,
                'kartu_stok_count' => $kartuStokCount,
                'activity_log_count' => $activityLogCount,
            ];
        });
    }
}
