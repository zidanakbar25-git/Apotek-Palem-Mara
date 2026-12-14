@php
    $formatRp = static function (float|int $amount): string {
        $rounded = (int) round($amount);
        $prefix = $rounded < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($rounded), 0, ',', '.');
    };
@endphp
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #999; padding: 6px; font-family: Arial, sans-serif; font-size: 10pt; }
        th { background: #D8ECD9; font-weight: bold; text-align: left; }
        .num { text-align: right; }
        .summary-row td { background: #F6FAF7; font-weight: bold; }
    </style>
</head>
<body>
    <h3>Apotek Palem Mara — Stock Opname: {{ $opname->label }}</h3>
    <p>
        Periode: {{ $periodDisplay ?? $opname->periode }} |
        Cakupan: {{ $opname->cakupan }} |
        Status: {{ $opname->status }} |
        Dicetak: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB oleh {{ $printedBy }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Obat</th>
                <th>No. Batch</th>
                <th>Kedaluwarsa</th>
                <th>Status Batch</th>
                <th>Satuan</th>
                <th class="num">Opname Periode Lalu</th>
                <th class="num">Stok Sistem</th>
                <th class="num">Stok Fisik</th>
                <th class="num">Selisih</th>
                <th class="num">Harga Beli (Rp)</th>
                <th class="num">Nilai Selisih (Rp)</th>
                <th>Alasan Selisih</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($summary['rows'] as $row)
                <tr>
                    <td>{{ $row['kode_barang'] }}</td>
                    <td>{{ $row['nama_barang'] }}</td>
                    <td>{{ $row['nomor_batch'] }}</td>
                    <td>{{ $row['ed_label'] }}</td>
                    <td>{{ $row['status_karantina'] ? 'Karantina' : ($row['is_expired'] ? 'Kedaluwarsa' : 'Layak Jual') }}</td>
                    <td>{{ $row['satuan_jual'] }}</td>
                    <td class="num">{{ $row['prev_stok_fisik'] !== null ? $row['prev_stok_fisik'] : '-' }}</td>
                    <td class="num">{{ $row['stok_sistem'] }}</td>
                    <td class="num">{{ $row['stok_fisik'] }}</td>
                    <td class="num">{{ $row['selisih'] }}</td>
                    <td class="num">{{ (int) round($row['harga_beli_snapshot']) }}</td>
                    <td class="num">{{ (int) round($row['nilai_selisih']) }}</td>
                    <td>{{ $row['alasan'] !== '' ? $row['alasan'] : '-' }}</td>
                </tr>
            @endforeach
            <tr class="summary-row">
                <td colspan="9">TOTAL SELISIH KURANG ({{ $summary['kurang']['barang_count'] }} jenis barang / {{ $summary['kurang']['batch_count'] }} batch)</td>
                <td class="num">-{{ $summary['kurang']['total_unit'] }}</td>
                <td></td>
                <td class="num">{{ $summary['kurang']['total_nilai'] > 0 ? '-'.(int) round($summary['kurang']['total_nilai']) : 0 }}</td>
                <td>{{ $summary['kurang']['total_nilai'] > 0 ? '-'.$formatRp($summary['kurang']['total_nilai']) : 'Rp 0' }}</td>
            </tr>
            <tr class="summary-row">
                <td colspan="9">TOTAL SELISIH LEBIH ({{ $summary['lebih']['barang_count'] }} jenis barang / {{ $summary['lebih']['batch_count'] }} batch)</td>
                <td class="num">+{{ $summary['lebih']['total_unit'] }}</td>
                <td></td>
                <td class="num">{{ (int) round($summary['lebih']['total_nilai']) }}</td>
                <td>{{ $summary['lebih']['total_nilai'] > 0 ? '+'.$formatRp($summary['lebih']['total_nilai']) : 'Rp 0' }}</td>
            </tr>
            <tr class="summary-row">
                <td colspan="9">SELISIH NETO</td>
                <td class="num">{{ $summary['net_unit'] }}</td>
                <td></td>
                <td class="num">{{ (int) round($summary['net_nilai']) }}</td>
                <td>{{ $formatRp($summary['net_nilai']) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
