<?php

namespace App\Http\Requests\Harga;

use App\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;

class CalculateHargaRequest extends FormRequest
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
        if ($barang instanceof Barang && $barang->jenis_barang === 'Konsinyasi') {
            return [
                'harga_beli' => ['required', 'numeric', 'min:0'],
                'harga_jual' => ['required', 'numeric', 'min:0'],
            ];
        }

        return [
            'unit_price' => ['required', 'numeric', 'min:0'],
            'qty' => ['required', 'integer', 'min:1'],
            'pack_size' => ['required', 'integer', 'min:1'],
            'disc1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'disc2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ppn' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'custom_margin' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'harga_beli.required' => 'Harga beli / setor konsinyasi wajib diisi.',
            'harga_beli.numeric' => 'Harga beli konsinyasi harus berupa angka.',
            'harga_beli.min' => 'Harga beli konsinyasi tidak boleh negatif.',
            'harga_jual.required' => 'Harga jual konsinyasi wajib diisi.',
            'harga_jual.numeric' => 'Harga jual konsinyasi harus berupa angka.',
            'harga_jual.min' => 'Harga jual konsinyasi tidak boleh negatif.',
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
            'custom_margin.numeric' => 'Margin kustom harus berupa angka.',
            'custom_margin.min' => 'Margin kustom tidak boleh negatif.',
            'custom_margin.max' => 'Margin kustom maksimal 1000%.',
        ];
    }
}
