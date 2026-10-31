<?php

namespace App\Http\Requests;

use App\Models\BerkasTahunAjaran;
use Illuminate\Foundation\Http\FormRequest;

class StoreBerkasTahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis_berkas_id' => ['required', 'exists:jenis_berkas,id'],
            'is_wajib' => ['boolean'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_berkas_id.required' => 'Jenis berkas wajib dipilih.',
            'jenis_berkas_id.exists' => 'Jenis berkas tidak ditemukan.',
            'urutan.integer' => 'Urutan harus berupa angka.',
            'urutan.min' => 'Urutan minimal 1.',
        ];
    }

    /**
     * Cek duplikat sebelum validasi lolos.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $tahunAjaranId = $this->route('tahunAjaranId') ?? $this->route('tahun_ajaran_id');

            if (! $tahunAjaranId || ! $this->jenis_berkas_id) {
                return;
            }

            $exists = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaranId)
                ->where('jenis_berkas_id', $this->jenis_berkas_id)
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'jenis_berkas_id',
                    'Berkas ini sudah terdaftar di tahun ajaran ini.'
                );
            }
        });
    }
}
