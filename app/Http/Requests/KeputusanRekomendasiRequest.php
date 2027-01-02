<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KeputusanRekomendasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->keanggotaanAktif()?->peran === 'pemilik';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('keputusan') && is_string($this->input('keputusan'))) {
            $this->merge([
                'keputusan' => strtolower(trim($this->input('keputusan'))),
            ]);
        }

        if ($this->has('catatan') && is_string($this->input('catatan'))) {
            $trimmed = trim($this->input('catatan'));
            $this->merge([
                'catatan' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'string', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keputusan.required' => 'Keputusan wajib dipilih (disetujui atau ditolak).',
            'keputusan.in' => 'Keputusan harus bernilai disetujui atau ditolak.',
            'catatan.required_if' => 'Catatan wajib diisi jika rekomendasi ditolak.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }
}
