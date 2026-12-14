<?php

namespace App\Http\Requests;

use App\Models\Kategori;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveKategoriRequest extends FormRequest
{
    /**
     * Pastikan hanya peran dengan izin barang:category_edit (Apoteker & Staff) yang dapat menambah/mengubah kategori margin.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('barang:category_edit') ?? false;
    }

    /**
     * Aturan validasi tambah/ubah kategori & rentang margin (FR-014, FR-015).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Kategori|int|string|null $routeKategori */
        $routeKategori = $this->route('kategori');
        $ignoreId = $routeKategori instanceof Kategori ? $routeKategori->id_kategori : $routeKategori;

        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori', 'nama_kategori')
                    ->ignore($ignoreId, 'id_kategori')
                    ->whereNull('deleted_at'),
            ],
            'margin_min' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'margin_max' => ['required', 'numeric', 'min:0', 'max:999.99', 'gte:margin_min'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia yang jelas (NFR-07).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar, gunakan nama lain.',
            'margin_min.required' => 'Margin minimum wajib diisi.',
            'margin_min.numeric' => 'Margin minimum harus berupa angka persentase.',
            'margin_min.min' => 'Margin minimum tidak boleh kurang dari 0%.',
            'margin_min.max' => 'Margin minimum maksimal 999,99%.',
            'margin_max.required' => 'Margin maksimum wajib diisi.',
            'margin_max.numeric' => 'Margin maksimum harus berupa angka persentase.',
            'margin_max.min' => 'Margin maksimum tidak boleh kurang dari 0%.',
            'margin_max.max' => 'Margin maksimum maksimal 999,99%.',
            'margin_max.gte' => 'Margin maksimum harus lebih besar atau sama dengan margin minimum.',
        ];
    }
}
