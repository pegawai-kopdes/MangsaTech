<?php

namespace App\Http\Requests;

use App\Models\ReferensiTanaman;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class AsetBenihRequest extends FormRequest
{
    private ?ReferensiTanaman $tanaman = null;

    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'tanaman_id' => [
                'bail', ...$wajib, 'integer', 'min:1',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $this->tanaman = ReferensiTanaman::untukBenih()->find($value);
                    if (! $this->tanaman) {
                        $fail('Pilih komoditas aktif yang memiliki data agronomi.');
                    }
                },
            ],
            'varietas' => ['nullable', 'string', 'max:150'],
            'jumlah_stok' => [...$wajib, 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'satuan' => [...$wajib, 'string', 'max:30'],
            'kondisi' => ['nullable', 'string', 'max:100'],
            'tanggal_kedaluwarsa' => ['nullable', 'date_format:Y-m-d'],
            'info_penyimpanan' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
        ];
    }

    public function dataBenih(): array
    {
        $data = $this->validated();
        if ($this->tanaman) {
            $data['nama_benih'] = $this->tanaman->nama_tanaman;
        }

        return $data;
    }

    public function messages(): array
    {
        return [
            'tanaman_id.required' => 'Komoditas wajib dipilih.',
            'jumlah_stok.required' => 'Jumlah stok wajib diisi.',
            'jumlah_stok.numeric' => 'Jumlah stok harus berupa angka.',
            'jumlah_stok.min' => 'Jumlah stok tidak boleh negatif.',
            'jumlah_stok.max' => 'Jumlah stok maksimal 9.999.999.999,99.',
            'jumlah_stok.decimal' => 'Jumlah stok maksimal dua angka di belakang koma.',
            'satuan.required' => 'Satuan wajib diisi.',
            'tanggal_kedaluwarsa.date_format' => 'Gunakan tanggal yang valid dengan format YYYY-MM-DD.',
        ];
    }
}
