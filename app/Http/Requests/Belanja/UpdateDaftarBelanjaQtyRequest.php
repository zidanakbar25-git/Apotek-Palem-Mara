<?php

namespace App\Http\Requests\Belanja;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDaftarBelanjaQtyRequest extends FormRequest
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
            'rencana_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rencana_qty.required' => 'Jumlah beli wajib diisi.',
            'rencana_qty.integer' => 'Jumlah beli harus berupa bilangan bulat.',
            'rencana_qty.min' => 'Jumlah beli minimal 1.',
            'rencana_qty.max' => 'Jumlah beli terlalu besar (maksimal 100.000).',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
