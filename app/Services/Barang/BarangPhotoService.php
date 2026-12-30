<?php

namespace App\Services\Barang;

use App\Models\Barang;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BarangPhotoService
{
    public const DIRECTORY = 'obat';

    public const DISK = 'public';

    public const MAX_SIZE_KB = 2048;

    /** @var list<string> */
    public const ALLOWED_MIMES = [
        'jpg',
        'jpeg',
        'png',
        'webp',
    ];

    /**
     * Simpan berkas foto obat baru ke disk lokal storage/app/public/obat dan hapus foto lokal lama bila ada.
     */
    public function storeFile(UploadedFile $file, ?string $previousFotoUrl = null): string
    {
        if ($previousFotoUrl !== null) {
            $this->deleteLocalFile($previousFotoUrl);
        }

        $storedPath = Storage::disk(self::DISK)->putFile(self::DIRECTORY, $file);

        return is_string($storedPath) ? $storedPath : '';
    }

    /**
     * Ganti foto obat pada model Barang dan simpan ke basis data.
     */
    public function replaceForBarang(Barang $barang, UploadedFile $file): Barang
    {
        $storedPath = $this->storeFile($file, $barang->foto_url);
        $barang->update(['foto_url' => $storedPath]);

        return $barang;
    }

    /**
     * Hapus foto lokal obat dan kosongkan kolom foto_url agar kembali ke placeholder bentuk sediaan.
     */
    public function deleteForBarang(Barang $barang): Barang
    {
        $this->deleteLocalFile($barang->foto_url);
        $barang->update(['foto_url' => null]);

        return $barang;
    }

    /**
     * Hapus berkas foto dari disk lokal jika nilai foto_url merujuk ke penyimpanan lokal.
     */
    public function deleteLocalFile(?string $fotoUrl): void
    {
        $raw = trim((string) ($fotoUrl ?? ''));
        if (
            $raw === ''
            || str_starts_with($raw, 'http://')
            || str_starts_with($raw, 'https://')
            || str_starts_with($raw, 'data:')
        ) {
            return;
        }

        $relativePath = str_starts_with($raw, self::DIRECTORY.'/')
            ? $raw
            : self::DIRECTORY.'/'.basename($raw);

        if (Storage::disk(self::DISK)->exists($relativePath)) {
            Storage::disk(self::DISK)->delete($relativePath);
        }
    }

    /**
     * Resolusi path absolut berkas foto obat di disk lokal secara aman dari path traversal.
     */
    public function resolveAbsolutePath(string $filename): ?string
    {
        $safeName = basename(trim($filename));
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            return null;
        }

        $relativePath = self::DIRECTORY.'/'.$safeName;
        if (! Storage::disk(self::DISK)->exists($relativePath)) {
            return null;
        }

        return Storage::disk(self::DISK)->path($relativePath);
    }
}
