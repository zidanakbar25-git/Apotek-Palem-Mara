<?php

namespace App\Http\Requests\Barang;

use App\Services\Barang\BarangPhotoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadFotoBarangRequest extends FormRequest
{
    /**
     * Hanya petugas dengan izin barang:crud yang dapat mengunggah atau mengganti foto obat.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('barang:crud') ?? false;
    }

    /**
     * Aturan validasi unggah foto obat lokal (JPG/PNG/WebP maks. 2 MB).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'foto' => [
                'required',
                'file',
                'image',
                'mimes:'.implode(',', BarangPhotoService::ALLOWED_MIMES),
                'max:'.BarangPhotoService::MAX_SIZE_KB,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Pilih berkas foto obat terlebih dahulu.',
            'foto.file' => 'Berkas foto tidak dapat dibaca.',
            'foto.image' => 'Berkas harus berupa gambar (JPG, PNG, atau WebP).',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
