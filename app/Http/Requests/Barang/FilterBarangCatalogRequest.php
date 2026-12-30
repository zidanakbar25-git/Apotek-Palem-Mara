<?php

namespace App\Http\Requests\Barang;

use App\Services\Barang\BarangCatalogService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterBarangCatalogRequest extends FormRequest
{
    /**
     * Pastikan hanya peran dengan izin route:barang yang dapat mengakses katalog obat.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('route:barang') ?? false;
    }

    /**
     * Aturan validasi parameter pencarian & filter katalog obat (APM-317, FR-018, FR-019).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'string', Rule::in(['katalog', 'daftar', 'supplier', 'satuan', 'kategori'])],
            'view' => ['nullable', 'string', Rule::in(['card', 'table'])],
            'search' => ['nullable', 'string', 'max:150'],
            'jenis_barang' => ['nullable', 'string', Rule::in(BarangCatalogService::JENIS_OPTIONS)],
            'golongan_obat' => ['nullable', 'string', Rule::in(BarangCatalogService::GOLONGAN_OPTIONS)],
            'kondisi_stok' => ['nullable', 'string', Rule::in(BarangCatalogService::KONDISI_STOK_OPTIONS)],
            'status' => ['nullable', 'string', Rule::in(BarangCatalogService::STATUS_OPTIONS)],
            'id_kategori' => ['nullable', 'integer', 'min:1'],
            'id_supplier' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:6', 'max:48'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia (NFR-07).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tab.in' => 'Submenu Data Obat tidak dikenal.',
            'view.in' => 'Mode tampilan katalog harus berupa Card atau Tabel.',
            'search.max' => 'Kata kunci pencarian maksimal 150 karakter.',
            'jenis_barang.in' => 'Filter jenis barang tidak valid.',
            'golongan_obat.in' => 'Filter golongan obat tidak valid.',
            'kondisi_stok.in' => 'Filter kondisi stok tidak valid.',
            'status.in' => 'Filter status obat harus berupa Aktif atau Nonaktif.',
            'id_kategori.integer' => 'Filter kategori tidak valid.',
            'id_supplier.integer' => 'Filter supplier tidak valid.',
            'per_page.min' => 'Jumlah item per halaman minimal 6.',
            'per_page.max' => 'Jumlah item per halaman maksimal 48.',
        ];
    }
}
