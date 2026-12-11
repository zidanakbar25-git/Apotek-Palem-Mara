<?php

namespace App\Services\Harga;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\RiwayatHarga;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PriceChangeLoggerService
{
    public const JENIS_HARGA_BELI = 'Harga Beli';

    public const JENIS_HARGA_JUAL = 'Harga Jual';

    /** @var list<string> */
    public const ALLOWED_JENIS_HARGA = [
        self::JENIS_HARGA_BELI,
        self::JENIS_HARGA_JUAL,
    ];

    /**
     * Catat perubahan satu jenis harga (Harga Beli atau Harga Jual) ke riwayat_harga dan activity_log.
     * Mengembalikan null jika harga lama dan harga baru sama.
     */
    public function record(
        Barang $barang,
        User $user,
        string $jenisHarga,
        float $hargaLama,
        float $hargaBaru,
        string $referensi,
        ?string $sumberKeterangan = null,
        ?CarbonInterface $tanggalPerubahan = null,
    ): ?RiwayatHarga {
        $this->validateInput($jenisHarga, $hargaLama, $hargaBaru, $referensi);

        $normalizedOld = round($hargaLama, 2);
        $normalizedNew = round($hargaBaru, 2);

        if ($normalizedOld === $normalizedNew) {
            return null;
        }

        $cleanRef = trim($referensi);
        $cleanNote = $sumberKeterangan !== null ? trim($sumberKeterangan) : null;
        $timestamp = $tanggalPerubahan ?? now();

        return DB::transaction(function () use (
            $barang,
            $user,
            $jenisHarga,
            $normalizedOld,
            $normalizedNew,
            $cleanRef,
            $cleanNote,
            $timestamp
        ): RiwayatHarga {
            $riwayat = RiwayatHarga::create([
                'id_barang' => $barang->id_barang,
                'id_user' => $user->id_user,
                'jenis_harga' => $jenisHarga,
                'referensi' => $cleanRef,
                'harga_lama' => $normalizedOld,
                'harga_baru' => $normalizedNew,
                'tanggal_perubahan' => $timestamp,
            ]);

            $detail = sprintf(
                '%s: %s -> %s%s',
                $barang->nama_barang,
                $this->formatRupiah($normalizedOld),
                $this->formatRupiah($normalizedNew),
                $cleanNote !== null && $cleanNote !== '' ? " ({$cleanNote})" : ''
            );

            ActivityLog::create([
                'id_user' => $user->id_user,
                'tanggal' => $timestamp,
                'role_snapshot' => (string) $user->role,
                'aktivitas' => $jenisHarga,
                'referensi' => $barang->kode_barang,
                'keterangan' => $detail,
            ]);

            return $riwayat;
        });
    }

    /**
     * Catat perubahan Harga Beli dan/atau Harga Jual sekaligus dalam satu transaksi atomik.
     *
     * @return array{
     *     harga_beli: ?RiwayatHarga,
     *     harga_jual: ?RiwayatHarga
     * }
     */
    public function recordPriceChanges(
        Barang $barang,
        User $user,
        float $oldBuyPrice,
        float $newBuyPrice,
        float $oldSellPrice,
        float $newSellPrice,
        string $referensi,
        ?string $sumberKeterangan = null,
        ?CarbonInterface $tanggalPerubahan = null,
    ): array {
        $this->validateInput(self::JENIS_HARGA_BELI, $oldBuyPrice, $newBuyPrice, $referensi);
        $this->validateInput(self::JENIS_HARGA_JUAL, $oldSellPrice, $newSellPrice, $referensi);

        $timestamp = $tanggalPerubahan ?? now();

        return DB::transaction(function () use (
            $barang,
            $user,
            $oldBuyPrice,
            $newBuyPrice,
            $oldSellPrice,
            $newSellPrice,
            $referensi,
            $sumberKeterangan,
            $timestamp
        ): array {
            $buyLog = $this->record(
                barang: $barang,
                user: $user,
                jenisHarga: self::JENIS_HARGA_BELI,
                hargaLama: $oldBuyPrice,
                hargaBaru: $newBuyPrice,
                referensi: $referensi,
                sumberKeterangan: $sumberKeterangan,
                tanggalPerubahan: $timestamp,
            );

            $sellLog = $this->record(
                barang: $barang,
                user: $user,
                jenisHarga: self::JENIS_HARGA_JUAL,
                hargaLama: $oldSellPrice,
                hargaBaru: $newSellPrice,
                referensi: $referensi,
                sumberKeterangan: $sumberKeterangan,
                tanggalPerubahan: $timestamp,
            );

            return [
                'harga_beli' => $buyLog,
                'harga_jual' => $sellLog,
            ];
        });
    }

    /**
     * Validasi seluruh parameter pencatatan perubahan harga.
     */
    protected function validateInput(
        string $jenisHarga,
        float $hargaLama,
        float $hargaBaru,
        string $referensi,
    ): void {
        if (! in_array($jenisHarga, self::ALLOWED_JENIS_HARGA, true)) {
            throw new InvalidArgumentException('Jenis harga harus berupa Harga Beli atau Harga Jual.');
        }

        if ($hargaLama < 0) {
            throw new InvalidArgumentException('Harga lama tidak boleh negatif.');
        }

        if ($hargaBaru < 0) {
            throw new InvalidArgumentException('Harga baru tidak boleh negatif.');
        }

        $cleanRef = trim($referensi);
        if ($cleanRef === '') {
            throw new InvalidArgumentException('Referensi perubahan harga wajib diisi.');
        }

        if (mb_strlen($cleanRef) > 60) {
            throw new InvalidArgumentException('Referensi perubahan harga maksimal 60 karakter.');
        }
    }

    /**
     * Format nominal rupiah untuk konsistensi pesan log aktivitas.
     */
    protected function formatRupiah(float $amount): string
    {
        return 'Rp '.number_format((int) round($amount), 0, ',', '.');
    }
}
