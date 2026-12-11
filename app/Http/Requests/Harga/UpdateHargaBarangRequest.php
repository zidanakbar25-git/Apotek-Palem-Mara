<?php

namespace App\Http\Requests\Harga;

use App\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHargaBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('barang:price') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        /** @var Barang|null $barang */
        $barang = $this->route('barang');
        $isConsignment = $barang instanceof Barang && $barang->jenis_barang === 'Konsinyasi';

        if ($isConsignment) {
            return [
                'harga_beli' => ['required', 'numeric', 'min:0'],
                'harga_jual' => ['required', 'numeric', 'gt:0'],
                'referensi' => ['nullable', 'string', 'max:60'],
            ];
        }

        return [
            'unit_price' => ['required', 'numeric', 'min:0'],
            'qty' => ['required', 'integer', 'min:1'],
            'pack_size' => ['required', 'integer', 'min:1'],
            'disc1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'disc2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ppn' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'margin' => ['required', 'numeric', 'min:0', 'max:1000'],
            'margin_mode' => ['nullable', 'string', 'in:preset,custom'],
            'referensi' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'harga_beli.required' => 'Harga beli / setor konsinyasi wajib diisi.',
            'harga_beli.numeric' => 'Harga beli harus berupa angka.',
            'harga_beli.min' => 'Harga beli tidak boleh negatif.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.gt' => 'Harga jual harus lebih besar dari 0.',
            'unit_price.required' => 'Harga beli per kemasan wajib diisi.',
            'unit_price.numeric' => 'Harga beli per kemasan harus berupa angka.',
            'unit_price.min' => 'Harga beli per kemasan tidak boleh negatif.',
            'qty.required' => 'Jumlah kemasan wajib diisi.',
            'qty.integer' => 'Jumlah kemasan harus berupa bilangan bulat.',
            'qty.min' => 'Jumlah kemasan minimal 1.',
            'pack_size.required' => 'Isi per kemasan wajib diisi.',
            'pack_size.integer' => 'Isi per kemasan harus berupa bilangan bulat.',
            'pack_size.min' => 'Isi per kemasan minimal 1.',
            'disc1.numeric' => 'Diskon I harus berupa angka.',
            'disc1.min' => 'Diskon I minimal 0%.',
            'disc1.max' => 'Diskon I maksimal 100%.',
            'disc2.numeric' => 'Diskon II harus berupa angka.',
            'disc2.min' => 'Diskon II minimal 0%.',
            'disc2.max' => 'Diskon II maksimal 100%.',
            'ppn.numeric' => 'PPN harus berupa angka.',
            'ppn.min' => 'PPN minimal 0%.',
            'ppn.max' => 'PPN maksimal 100%.',
            'margin.required' => 'Persentase margin wajib diisi.',
            'margin.numeric' => 'Persentase margin harus berupa angka.',
            'margin.min' => 'Persentase margin tidak boleh negatif.',
            'margin.max' => 'Persentase margin maksimal 1000%.',
            'margin_mode.in' => 'Mode margin tidak valid.',
            'referensi.max' => 'Referensi maksimal 60 karakter.',
        ];
    }
}
