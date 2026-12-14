<?php

namespace App\Services\StockOpname;

use App\Models\BatchBarang;
use App\Models\DetailStockOpname;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateStockOpnameService
{
    /** @var list<string> */
    public const CAKUPAN_OPTIONS = [
        'Semua Barang',
        'Prekursor',
        'Konsinyasi',
    ];

    /** @var array<int, string> */
    private const BULAN_SINGKAT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Bentuk kode periode ringkas (YYYYMMDD-YYYYMMDD, 17 karakter <= VARCHAR(20))
     * serta label standar Bahasa Indonesia dari rentang tanggal opname.
     *
     * @return array{periode: string, label: string}
     */
    public static function buildPeriodMetaFromRange(string $tanggalMulai, string $tanggalSelesai): array
    {
        $start = Carbon::parse($tanggalMulai)->startOfDay();
        $end = Carbon::parse($tanggalSelesai)->startOfDay();

        if ($end->lt($start)) {
            throw new InvalidArgumentException('Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
        }

        $periode = $start->format('Ymd').'-'.$end->format('Ymd');

        $startLabel = self::formatShortIndoDate($start);
        $endLabel = self::formatShortIndoDate($end);
        $label = $start->isSameDay($end)
            ? "Opname {$startLabel}"
            : "Opname {$startLabel} – {$endLabel}";

        return [
            'periode' => $periode,
            'label' => $label,
        ];
    }

    /**
     * Ambil tanggal akhir yang dinormalisasi (YYYY-MM-DD) dari kode periode
     * agar format lama (YYYY-Q#) maupun rentang tanggal (YYYYMMDD-YYYYMMDD) dapat diurutkan akurat.
     */
    public static function parsePeriodEndDate(string $periode): string
    {
        if (preg_match('/^(\d{4})(\d{2})(\d{2})-(\d{4})(\d{2})(\d{2})$/', $periode, $m) === 1) {
            return "{$m[4]}-{$m[5]}-{$m[6]}";
        }

        if (preg_match('/^(\d{4})-Q([1-4])$/', $periode, $m) === 1) {
            $year = (int) $m[1];
            $endMonth = ((int) $m[2]) * 3;

            return Carbon::create($year, $endMonth, 1)->endOfMonth()->toDateString();
        }

        return '1970-01-01';
    }

    /**
     * Tampilkan kode periode dalam format yang ramah dibaca pengguna.
     */
    public static function formatPeriodDisplay(string $periode): string
    {
        if (preg_match('/^(\d{4})(\d{2})(\d{2})-(\d{4})(\d{2})(\d{2})$/', $periode, $m) === 1) {
            $start = Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3]);
            $end = Carbon::createFromDate((int) $m[4], (int) $m[5], (int) $m[6]);

            return $start->isSameDay($end)
                ? self::formatShortIndoDate($start)
                : self::formatShortIndoDate($start).' – '.self::formatShortIndoDate($end);
        }

        return $periode;
    }

    /**
     * Buat sesi stock opname baru berdasarkan rentang tanggal pilihan pengguna
     * beserta salinan snapshot stok sistem dan harga beli per batch.
     *
     * @param  array{
     *     tanggal_mulai: string,
     *     tanggal_selesai: string,
     *     cakupan: string,
     *     label?: ?string
     * }  $payload
     */
    public function execute(User $user, array $payload): StockOpname
    {
        $cakupan = (string) $payload['cakupan'];

        if (! in_array($cakupan, self::CAKUPAN_OPTIONS, true)) {
            throw new InvalidArgumentException('Cakupan stock opname tidak valid.');
        }

        $periodMeta = self::buildPeriodMetaFromRange(
            (string) $payload['tanggal_mulai'],
            (string) $payload['tanggal_selesai'],
        );
        $periode = $periodMeta['periode'];
        $customLabel = trim((string) ($payload['label'] ?? ''));
        $label = $customLabel !== '' ? $customLabel : $periodMeta['label'];

        $duplicateSession = StockOpname::query()
            ->where('periode', $periode)
            ->where('cakupan', $cakupan)
            ->first();

        if ($duplicateSession !== null) {
            $periodDisplay = self::formatPeriodDisplay($periode);
            throw new InvalidArgumentException(
                "Sesi stock opname untuk rentang {$periodDisplay} dengan cakupan {$cakupan} sudah ada ({$duplicateSession->status})."
            );
        }

        $openDraft = StockOpname::query()
            ->where('status', 'Draf')
            ->where('cakupan', $cakupan)
            ->first();

        if ($openDraft !== null) {
            throw new InvalidArgumentException(
                "Masih ada sesi draf aktif untuk cakupan {$cakupan} ({$openDraft->label}). Lanjutkan atau selesaikan draf tersebut terlebih dahulu."
            );
        }

        $batches = BatchBarang::query()
            ->select('batch_barang.*')
            ->join('barang', 'barang.id_barang', '=', 'batch_barang.id_barang')
            ->whereNull('barang.deleted_at')
            ->where('barang.status', 'Aktif')
            ->when(
                $cakupan !== 'Semua Barang',
                fn ($query) => $query->where('barang.jenis_barang', $cakupan)
            )
            ->with('barang')
            ->orderBy('barang.kode_barang')
            ->orderBy('batch_barang.tanggal_kadaluarsa')
            ->orderBy('batch_barang.nomor_batch')
            ->get();

        if ($batches->isEmpty()) {
            throw new InvalidArgumentException(
                "Tidak ada batch barang aktif pada cakupan {$cakupan} untuk dibuatkan sesi stock opname."
            );
        }

        return DB::transaction(function () use ($user, $periode, $label, $cakupan, $batches): StockOpname {
            $now = now();

            $stockOpname = StockOpname::create([
                'periode' => $periode,
                'label' => $label,
                'cakupan' => $cakupan,
                'status' => 'Draf',
                'tanggal_dibuat' => $now,
                'tanggal_konfirmasi' => null,
                'id_user_draf' => $user->id_user,
                'id_user_validasi' => null,
            ]);

            $detailRows = [];
            foreach ($batches as $batch) {
                $stokSistem = (int) $batch->stok;

                $detailRows[] = [
                    'id_stock_opname' => $stockOpname->id_stock_opname,
                    'id_batch_barang' => $batch->id_batch_barang,
                    'stok_sistem' => $stokSistem,
                    'stok_fisik' => $stokSistem,
                    'selisih' => 0,
                    'harga_beli_snapshot' => (float) ($batch->barang?->harga_beli ?? 0),
                    'alasan' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DetailStockOpname::insert($detailRows);

            return $stockOpname->fresh(['userDraf', 'userValidasi', 'detailStockOpname']);
        });
    }

    private static function formatShortIndoDate(Carbon $date): string
    {
        $monthName = self::BULAN_SINGKAT[(int) $date->month] ?? $date->format('M');

        return "{$date->day} {$monthName} {$date->year}";
    }
}
