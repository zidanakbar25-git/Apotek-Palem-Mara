<?php

namespace App\Http\Requests\Belanja;

use Illuminate\Foundation\Http\FormRequest;

class BulkUpdateDaftarBelanjaQtyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('belanja:manage') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantities.required' => 'Tidak ada perubahan jumlah beli yang dikirim.',
            'quantities.array' => 'Format data jumlah beli tidak valid.',
            'quantities.*.required' => 'Setiap jumlah beli wajib diisi.',
            'quantities.*.integer' => 'Jumlah beli harus berupa bilangan bulat.',
            'quantities.*.min' => 'Jumlah beli minimal 1.',
            'quantities.*.max' => 'Jumlah beli maksimal 100.000.',
        ];
    }
}
