<?php

namespace App\Services;

use InvalidArgumentException;

class PenerimaanCalculationService
{
    /**
     * Menghitung rincian harga satu item penerimaan.
     *
     * Diskon kedua diterapkan setelah diskon pertama.
     * PPN dihitung dari harga setelah seluruh diskon.
     */
    public function calculateItem(
        float $hargaKemasan,
        int $jumlahKemasan,
        float $diskon1,
        float $diskon2,
        float $ppn,
        int $isiPerKemasan
    ): array {
        if ($hargaKemasan < 0) {
            throw new InvalidArgumentException(
                'Harga kemasan tidak boleh negatif.'
            );
        }

        if ($jumlahKemasan < 1 || $isiPerKemasan < 1) {
            throw new InvalidArgumentException(
                'Jumlah kemasan dan isi per kemasan harus minimal 1.'
            );
        }

        foreach ([
            'Diskon pertama' => $diskon1,
            'Diskon kedua' => $diskon2,
            'PPN' => $ppn,
        ] as $label => $nilai) {
            if ($nilai < 0 || $nilai > 100) {
                throw new InvalidArgumentException(
                    "$label harus antara 0 sampai 100 persen."
                );
            }
        }

        $totalSebelumDiskon = round(
            $hargaKemasan * $jumlahKemasan,
            2
        );

        $nilaiDiskon1 = round(
            $totalSebelumDiskon * $diskon1 / 100,
            2
        );

        $setelahDiskon1 = $totalSebelumDiskon - $nilaiDiskon1;

        $nilaiDiskon2 = round(
            $setelahDiskon1 * $diskon2 / 100,
            2
        );

        $setelahDiskon = $setelahDiskon1 - $nilaiDiskon2;

        $nilaiPpn = round(
            $setelahDiskon * $ppn / 100,
            2
        );

        $totalSetelahPajak = round(
            $setelahDiskon + $nilaiPpn,
            2
        );

        $totalSatuanJual = $jumlahKemasan * $isiPerKemasan;

        $hargaBeliSatuan = round(
            $totalSetelahPajak / $totalSatuanJual,
            2
        );

        return [
            'jumlah_kemasan' => $jumlahKemasan,
            'isi_per_kemasan' => $isiPerKemasan,
            'total_satuan_jual' => $totalSatuanJual,

            'harga_kemasan' => round($hargaKemasan, 2),
            'total_sebelum_diskon' => $totalSebelumDiskon,

            'diskon_1' => $diskon1,
            'nilai_diskon_1' => $nilaiDiskon1,

            'diskon_2' => $diskon2,
            'nilai_diskon_2' => $nilaiDiskon2,

            'total_setelah_diskon' => round($setelahDiskon, 2),

            'ppn' => $ppn,
            'nilai_ppn' => $nilaiPpn,

            'subtotal' => $totalSetelahPajak,
            'harga_beli_satuan' => $hargaBeliSatuan,
        ];
    }

    /**
     * Menghitung total seluruh item penerimaan.
     */
    public function calculateTotal(array $items): float
    {
        return round(
            array_sum(array_column($items, 'subtotal')),
            2
        );
    }
}
