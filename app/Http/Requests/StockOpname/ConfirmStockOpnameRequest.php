<?php

namespace App\Http\Requests\StockOpname;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmStockOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('opname:final') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['nullable', 'array'],
            'items.*.stok_fisik' => ['required_with:items', 'integer', 'min:0'],
            'items.*.alasan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.array' => 'Format daftar item opname tidak valid.',
            'items.*.stok_fisik.required_with' => 'Stok fisik wajib diisi pada setiap baris.',
            'items.*.stok_fisik.integer' => 'Stok fisik harus berupa angka bulat.',
            'items.*.stok_fisik.min' => 'Stok fisik tidak boleh bernilai negatif.',
            'items.*.alasan.max' => 'Alasan selisih maksimal 500 karakter.',
        ];
    }
}
