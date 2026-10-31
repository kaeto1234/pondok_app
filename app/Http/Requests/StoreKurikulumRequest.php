<?php

namespace App\Http\Requests;

use App\Models\Kurikulum;
use Illuminate\Foundation\Http\FormRequest;

class StoreKurikulumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'tingkat_diniyah_id' => ['required', 'exists:tingkat_diniyah,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran_id.exists' => 'Tahun ajaran tidak ditemukan.',
            'tingkat_diniyah_id.required' => 'Tingkat diniyah wajib dipilih.',
            'tingkat_diniyah_id.exists' => 'Tingkat diniyah tidak ditemukan.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'mata_pelajaran_id.exists' => 'Mata pelajaran tidak ditemukan.',
        ];
    }

    /**
     * Cek duplikat kurikulum setelah rule dasar lolos.
     * Unique constraint di DB: unique_kurikulum
     * (tahun_ajaran_id, tingkat_diniyah_id, mata_pelajaran_id)
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $exists = Kurikulum::where('tahun_ajaran_id', $this->tahun_ajaran_id)
                ->where('tingkat_diniyah_id', $this->tingkat_diniyah_id)
                ->where('mata_pelajaran_id', $this->mata_pelajaran_id)
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'mata_pelajaran_id',
                    'Mapel ini sudah ada di kurikulum tingkat tersebut.'
                );
            }
        });
    }
}
