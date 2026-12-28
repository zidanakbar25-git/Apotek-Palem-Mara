<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Generator PDF 1.4 murni PHP (tanpa dependency eksternal, 100% offline)
 * untuk dokumen Daftar Belanja (Defekta) Apotek Palem Mara.
 */
class DaftarBelanjaPdfService
{
    private const PAGE_WIDTH = 841.89; // A4 Landscape (pt)

    private const PAGE_HEIGHT = 595.28;

    private const MARGIN_X = 32.0;

    private const MARGIN_TOP = 34.0;

    private const MARGIN_BOTTOM = 38.0;

    /**
     * Bangun binary PDF 1.4 untuk Daftar Belanja yang sudah dikelompokkan per supplier.
     *
     * @param  Collection<int, array<string, mixed>>  $groups
     * @param  array<string, mixed>  $summary
     * @param  array<string, string>  $meta
     */
    public function generate(Collection $groups, array $summary, array $meta = []): string
    {
        $printedAt = $meta['printed_at'] ?? Carbon::now('Asia/Jakarta')->format('d/m/Y H:i').' WIB';
        $printedBy = $this->sanitize($meta['printed_by'] ?? 'Petugas');
        $filterInfo = $this->sanitize($meta['filter_info'] ?? 'Semua Supplier & Semua Pemicu');

        $pages = [];
        $stream = '';
        $y = 0.0;

        $startPage = function (bool $isFirstPage) use (&$stream, &$y, $printedAt, $printedBy, $filterInfo, $summary): void {
            $stream = '';
            $y = self::PAGE_HEIGHT - self::MARGIN_TOP;

            // Header judul
            $stream .= $this->fillRect(self::MARGIN_X, $y - 36, self::PAGE_WIDTH - (self::MARGIN_X * 2), 36, 0.06, 0.54, 0.26);
            $stream .= $this->text(self::MARGIN_X + 12, $y - 16, 'APOTEK PALEM MARA - DAFTAR BELANJA (DEFEKTA)', 12.5, true, 1.0, 1.0, 1.0);
            $stream .= $this->text(
                self::MARGIN_X + 12,
                $y - 29,
                "Dicetak: {$printedAt} | Petugas: {$printedBy} | Filter: {$filterInfo}",
                8.0,
                false,
                0.92,
                0.98,
                0.94,
            );
            $y -= 48;

            if ($isFirstPage) {
                $summaryLine = sprintf(
                    'Ringkasan: %d item pada %d supplier | Habis: %d | Menipis: %d | Kedaluwarsa: %d (%d batch) | Total Qty: %d | Estimasi: %s',
                    (int) ($summary['total_items'] ?? 0),
                    (int) ($summary['total_suppliers'] ?? 0),
                    (int) ($summary['count_habis'] ?? 0),
                    (int) ($summary['count_menipis'] ?? 0),
                    (int) ($summary['count_kedaluwarsa'] ?? 0),
                    (int) ($summary['total_expired_batches'] ?? 0),
                    (int) ($summary['total_rencana_qty'] ?? 0),
                    $this->formatRp((float) ($summary['estimasi_total'] ?? 0)),
                );

                $stream .= $this->fillRect(self::MARGIN_X, $y - 20, self::PAGE_WIDTH - (self::MARGIN_X * 2), 20, 0.94, 0.98, 0.95);
                $stream .= $this->strokeRect(self::MARGIN_X, $y - 20, self::PAGE_WIDTH - (self::MARGIN_X * 2), 20, 0.80, 0.87, 0.83);
                $stream .= $this->text(self::MARGIN_X + 8, $y - 13, $summaryLine, 8.2, true, 0.09, 0.16, 0.13);
                $y -= 30;
            }
        };

        $flushPage = function () use (&$pages, &$stream): void {
            if ($stream !== '') {
                $pages[] = $stream;
                $stream = '';
            }
        };

        $ensureSpace = function (float $needed) use (&$y, $flushPage, $startPage): void {
            if (($y - $needed) < self::MARGIN_BOTTOM) {
                $flushPage();
                $startPage(false);
            }
        };

        // Lebar total konten = 841.89 - 64 = 777.89 pt
        $columns = [
            ['label' => 'No', 'w' => 24.0, 'align' => 'L'],
            ['label' => 'Kode', 'w' => 56.0, 'align' => 'L'],
            ['label' => 'Nama Obat / Barang', 'w' => 176.0, 'align' => 'L'],
            ['label' => 'Satuan', 'w' => 52.0, 'align' => 'L'],
            ['label' => 'Stok', 'w' => 44.0, 'align' => 'R'],
            ['label' => 'Min', 'w' => 38.0, 'align' => 'R'],
            ['label' => 'Alasan Pemicu', 'w' => 138.0, 'align' => 'L'],
            ['label' => 'Usulan', 'w' => 48.0, 'align' => 'R'],
            ['label' => 'Rencana', 'w' => 52.0, 'align' => 'R'],
            ['label' => 'Harga Beli', 'w' => 70.0, 'align' => 'R'],
            ['label' => 'Est. Subtotal', 'w' => 79.89, 'align' => 'R'],
        ];

        $drawTableHeader = function () use (&$stream, &$y, $columns): void {
            $rowH = 19.0;
            $x = self::MARGIN_X;
            $stream .= $this->fillRect($x, $y - $rowH, self::PAGE_WIDTH - (self::MARGIN_X * 2), $rowH, 0.85, 0.93, 0.85);
            foreach ($columns as $col) {
                $stream .= $this->strokeRect($x, $y - $rowH, $col['w'], $rowH, 0.72, 0.80, 0.75);
                $stream .= $this->cellText($x, $y - 12.5, $col['w'], $col['label'], 7.8, true, $col['align']);
                $x += $col['w'];
            }
            $y -= $rowH;
        };

        $startPage(true);

        if ($groups->isEmpty()) {
            $stream .= $this->text(
                self::MARGIN_X,
                $y - 16,
                'Tidak ada barang aktif yang memenuhi kriteria Daftar Belanja (stok habis, menipis, atau kedaluwarsa).',
                9.5,
                false,
                0.35,
                0.44,
                0.40,
            );
        } else {
            foreach ($groups as $group) {
                $ensureSpace(64.0);

                // Banner Supplier
                $bannerH = 22.0;
                $contentW = self::PAGE_WIDTH - (self::MARGIN_X * 2);
                $stream .= $this->fillRect(self::MARGIN_X, $y - $bannerH, $contentW, $bannerH, 0.91, 0.96, 0.93);
                $stream .= $this->strokeRect(self::MARGIN_X, $y - $bannerH, $contentW, $bannerH, 0.65, 0.78, 0.71);

                $supplierHeader = sprintf(
                    'SUPPLIER: %s (%s) | Jenis: %s | Kontak: %s',
                    $this->sanitize((string) ($group['nama_supplier'] ?? '-')),
                    $this->sanitize((string) ($group['kode_supplier'] ?? '-')),
                    $this->sanitize((string) ($group['jenis_supplier'] ?? '-')),
                    $this->sanitize((string) ($group['kontak'] ?? '-')),
                );
                $stream .= $this->text(self::MARGIN_X + 8, $y - 14.5, $supplierHeader, 8.8, true, 0.04, 0.42, 0.20);
                $y -= $bannerH;

                $drawTableHeader();

                $rowNo = 1;
                foreach ($group['items'] as $item) {
                    $rowH = 18.0;
                    if (($y - $rowH) < self::MARGIN_BOTTOM) {
                        $flushPage();
                        $startPage(false);

                        $stream .= $this->text(
                            self::MARGIN_X,
                            $y - 10,
                            'Lanjutan Supplier: '.$this->sanitize((string) ($group['nama_supplier'] ?? '-')),
                            8.2,
                            true,
                            0.04,
                            0.42,
                            0.20,
                        );
                        $y -= 16;
                        $drawTableHeader();
                    }

                    $cells = [
                        (string) $rowNo,
                        (string) $item['kode_barang'],
                        $this->truncate((string) $item['nama_barang'], 34),
                        $this->truncate((string) $item['satuan_jual'], 10),
                        (string) $item['stok_aktif'],
                        (string) $item['stok_minimum'],
                        $this->truncate((string) $item['pemicu_labels'], 27),
                        (string) $item['usulan_qty'],
                        (string) $item['rencana_qty'],
                        $this->formatRp((float) $item['harga_beli']),
                        $this->formatRp((float) $item['estimasi_subtotal']),
                    ];

                    $x = self::MARGIN_X;
                    $isStripe = ($rowNo % 2) === 0;
                    if ($isStripe) {
                        $stream .= $this->fillRect($x, $y - $rowH, $contentW, $rowH, 0.98, 0.99, 0.98);
                    }

                    foreach ($columns as $idx => $col) {
                        $stream .= $this->strokeRect($x, $y - $rowH, $col['w'], $rowH, 0.82, 0.87, 0.84);
                        $isBoldCell = $idx === 8 || $idx === 10;
                        $stream .= $this->cellText($x, $y - 12.0, $col['w'], $cells[$idx], 7.8, $isBoldCell, $col['align']);
                        $x += $col['w'];
                    }

                    $y -= $rowH;
                    $rowNo++;
                }

                // Subtotal supplier
                $ensureSpace(22.0);
                $subH = 19.0;
                $stream .= $this->fillRect(self::MARGIN_X, $y - $subH, $contentW, $subH, 0.95, 0.98, 0.96);
                $stream .= $this->strokeRect(self::MARGIN_X, $y - $subH, $contentW, $subH, 0.72, 0.80, 0.75);
                $subLabel = sprintf(
                    'Subtotal %s (%d item) | Total Rencana Beli: %d',
                    $this->sanitize((string) ($group['nama_supplier'] ?? '-')),
                    (int) ($group['total_items'] ?? 0),
                    (int) ($group['total_qty'] ?? 0),
                );
                $stream .= $this->text(self::MARGIN_X + 8, $y - 12.5, $subLabel, 8.0, true, 0.09, 0.16, 0.13);
                $stream .= $this->cellText(
                    self::MARGIN_X + $contentW - 150.0,
                    $y - 12.5,
                    146.0,
                    'Est. '.$this->formatRp((float) ($group['estimasi_total'] ?? 0)),
                    8.2,
                    true,
                    'R',
                );
                $y -= ($subH + 12.0);
            }

            // Grand Total Box
            $ensureSpace(28.0);
            $contentW = self::PAGE_WIDTH - (self::MARGIN_X * 2);
            $totalH = 24.0;
            $stream .= $this->fillRect(self::MARGIN_X, $y - $totalH, $contentW, $totalH, 0.85, 0.93, 0.85);
            $stream .= $this->strokeRect(self::MARGIN_X, $y - $totalH, $contentW, $totalH, 0.06, 0.54, 0.26);
            $grandLeft = sprintf(
                'GRAND TOTAL DAFTAR BELANJA: %d item (%d supplier) | Total Rencana Qty: %d',
                (int) ($summary['total_items'] ?? 0),
                (int) ($summary['total_suppliers'] ?? 0),
                (int) ($summary['total_rencana_qty'] ?? 0),
            );
            $stream .= $this->text(self::MARGIN_X + 10, $y - 15.5, $grandLeft, 8.8, true, 0.04, 0.42, 0.20);
            $stream .= $this->cellText(
                self::MARGIN_X + $contentW - 170.0,
                $y - 15.5,
                164.0,
                $this->formatRp((float) ($summary['estimasi_total'] ?? 0)),
                9.2,
                true,
                'R',
            );
        }

        $flushPage();

        // Tambahkan footer nomor halaman pada setiap halaman
        $totalPages = count($pages);
        foreach ($pages as $index => $pageContent) {
            $pageNum = $index + 1;
            $footer = $this->text(
                self::MARGIN_X,
                18.0,
                'Apotek Palem Mara - Dokumen Daftar Belanja (Defekta) Offline',
                7.5,
                false,
                0.42,
                0.50,
                0.46,
            );
            $footer .= $this->cellText(
                self::PAGE_WIDTH - self::MARGIN_X - 100.0,
                18.0,
                100.0,
                "Halaman {$pageNum} / {$totalPages}",
                7.5,
                false,
                'R',
            );
            $pages[$index] = $pageContent.$footer;
        }

        return $this->compilePdf($pages);
    }

    /**
     * Kompilasi array content-stream halaman menjadi berkas PDF 1.4 valid.
     *
     * @param  list<string>  $pageStreams
     */
    protected function compilePdf(array $pageStreams): string
    {
        $objects = [];

        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageObjectIds = [];
        $nextId = 5;

        foreach ($pageStreams as $content) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageObjectIds[] = "{$pageId} 0 R";

            $length = strlen($content);
            $objects[$contentId] = "<< /Length {$length} >>\nstream\n{$content}\nendstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId,
            );
        }

        $kids = implode(' ', $pageObjectIds);
        $count = count($pageObjectIds);
        $objects[2] = "<< /Type /Pages /Kids [ {$kids} ] /Count {$count} >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjCount = count($objects) + 1;

        $pdf .= "xref\n0 {$totalObjCount}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjCount; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size {$totalObjCount} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    protected function fillRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): string
    {
        return sprintf("q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q\n", $r, $g, $b, $x, $y, $w, $h);
    }

    protected function strokeRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): string
    {
        return sprintf("q 0.5 w %.3F %.3F %.3F RG %.2F %.2F %.2F %.2F re S Q\n", $r, $g, $b, $x, $y, $w, $h);
    }

    protected function text(
        float $x,
        float $y,
        string $text,
        float $size = 8.5,
        bool $bold = false,
        float $r = 0.09,
        float $g = 0.16,
        float $b = 0.13,
    ): string {
        $font = $bold ? 'F2' : 'F1';
        $escaped = $this->escapePdfText($this->sanitize($text));

        return sprintf(
            "q BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET Q\n",
            $font,
            $size,
            $r,
            $g,
            $b,
            $x,
            $y,
            $escaped,
        );
    }

    protected function cellText(
        float $x,
        float $y,
        float $colWidth,
        string $text,
        float $size,
        bool $bold,
        string $align = 'L',
    ): string {
        $clean = $this->sanitize($text);
        $pad = 4.0;

        if ($align === 'R') {
            $approxWidth = strlen($clean) * ($size * ($bold ? 0.54 : 0.50));
            $tx = max($x + $pad, $x + $colWidth - $pad - $approxWidth);
        } else {
            $tx = $x + $pad;
        }

        return $this->text($tx, $y, $clean, $size, $bold);
    }

    protected function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    protected function sanitize(string $text): string
    {
        $replaced = str_replace(
            ['—', '–', '•', '→', '“', '”', '‘', '’'],
            ['-', '-', '|', '->', '"', '"', "'", "'"],
            $text,
        );

        return preg_replace('/[^\x20-\x7E]/', '', $replaced) ?? '';
    }

    protected function truncate(string $text, int $maxLength): string
    {
        $clean = $this->sanitize($text);
        if (strlen($clean) <= $maxLength) {
            return $clean;
        }

        return substr($clean, 0, max(1, $maxLength - 3)).'...';
    }

    protected function formatRp(float $amount): string
    {
        $rounded = (int) round($amount);
        $prefix = $rounded < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($rounded), 0, ',', '.');
    }
}
