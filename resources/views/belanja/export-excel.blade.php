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
        table { border-collapse: collapse; width: 100%; margin-bottom: 14px; }
        th, td { border: 1px solid #999; padding: 6px; font-family: Arial, sans-serif; font-size: 10pt; }
        th { background: #D8ECD9; font-weight: bold; text-align: left; }
        .num { text-align: right; }
        .supplier-row td { background: #E6F4EA; font-weight: bold; color: #0B6B34; }
        .summary-row td { background: #F6FAF7; font-weight: bold; }
        .grand-row td { background: #D8ECD9; font-weight: bold; color: #0B6B34; }
    </style>
</head>
<body>
    <h3>Apotek Palem Mara — Daftar Belanja (Defekta)</h3>
    <p>
        Filter: {{ $filterInfo }} |
        Total Item: {{ $summary['total_items'] }} ({{ $summary['total_suppliers'] }} Supplier) |
        Dicetak: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB oleh {{ $printedBy }}
    </p>

    @forelse ($groups as $group)
        <table>
            <thead>
                <tr class="supplier-row">
                    <td colspan="12">
                        SUPPLIER: {{ $group['nama_supplier'] }} ({{ $group['kode_supplier'] }}) —
                        Jenis: {{ $group['jenis_supplier'] }} |
                        Kontak: {{ $group['kontak'] }}
                    </td>
                </tr>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Obat / Barang</th>
                    <th>Kandungan</th>
                    <th>Satuan</th>
                    <th class="num">Stok Aktif</th>
                    <th class="num">Stok Min</th>
                    <th class="num">Stok ED</th>
                    <th>Alasan Pemicu</th>
                    <th class="num">Usulan Awal</th>
                    <th class="num">Rencana Beli</th>
                    <th class="num">Estimasi Subtotal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($group['items'] as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $item['kode_barang'] }}</td>
                        <td>{{ $item['nama_barang'] }}</td>
                        <td>{{ $item['kandungan'] }}</td>
                        <td>{{ $item['satuan_jual'] }}</td>
                        <td class="num">{{ $item['stok_aktif'] }}</td>
                        <td class="num">{{ $item['stok_minimum'] }}</td>
                        <td class="num">{{ $item['stok_kedaluwarsa'] }}</td>
                        <td>{{ $item['pemicu_labels'] }}</td>
                        <td class="num">{{ $item['usulan_qty'] }}</td>
                        <td class="num">{{ $item['rencana_qty'] }}</td>
                        <td class="num">{{ (int) round($item['estimasi_subtotal']) }}</td>
                    </tr>
                @endforeach
                <tr class="summary-row">
                    <td colspan="10">SUBTOTAL {{ strtoupper($group['nama_supplier']) }} ({{ $group['total_items'] }} item)</td>
                    <td class="num">{{ $group['total_qty'] }}</td>
                    <td class="num">{{ (int) round($group['estimasi_total']) }}</td>
                </tr>
            </tbody>
        </table>
    @empty
        <p>Tidak ada barang yang memenuhi kriteria Daftar Belanja.</p>
    @endforelse

    @if ($groups->isNotEmpty())
        <table>
            <tbody>
                <tr class="grand-row">
                    <td>GRAND TOTAL DAFTAR BELANJA ({{ $summary['total_items'] }} item / {{ $summary['total_suppliers'] }} supplier)</td>
                    <td class="num">Total Rencana Qty: {{ $summary['total_rencana_qty'] }}</td>
                    <td class="num">{{ $formatRp($summary['estimasi_total']) }}</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
