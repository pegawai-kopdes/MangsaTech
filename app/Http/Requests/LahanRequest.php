<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LahanRequest extends FormRequest
{
    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'nama_lahan' => [...$wajib, 'string', 'max:150'],
            'lokasi' => ['nullable', 'string'],
            'luas_lahan' => [...$wajib, 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'satuan_luas' => ['sometimes', 'required', 'string', 'max:20'],
            'jenis_tanah' => [...$wajib, 'string', 'max:100'],
            'ph_tanah' => ['nullable', 'numeric', 'between:0,14'],
            'kelembapan_tanah' => ['nullable', 'numeric', 'between:0,100'],
            'sumber_air' => ['nullable', 'string', 'max:100'],
            'lintang' => ['nullable', 'numeric', 'between:-90,90'],
            'bujur' => ['nullable', 'numeric', 'between:-180,180'],
            'catatan' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'numeric' => ':Attribute harus berupa angka.',
            'luas_lahan.max' => 'Luas lahan maksimal 9.999.999.999,99.',
            'nama_lahan.required' => 'Nama lahan wajib diisi.',
            'jenis_tanah.required' => 'Jenis tanah wajib diisi.',
            'luas_lahan.required' => 'Luas lahan wajib diisi.',
            'luas_lahan.gt' => 'Luas lahan harus lebih dari 0.',
            'luas_lahan.decimal' => 'Luas lahan maksimal dua angka di belakang koma.',
            'ph_tanah.between' => 'pH tanah harus antara 0 dan 14.',
            'kelembapan_tanah.between' => 'Kelembapan tanah harus antara 0 dan 100 persen.',
            'lintang.between' => 'Lintang harus antara -90 dan 90.',
            'bujur.between' => 'Bujur harus antara -180 dan 180.',
        ];
    }
}
