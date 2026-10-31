<?php

namespace App\Http\Requests;

use App\Models\JenisUjian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJenisUjianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $jenisUjian = $this->route('jenis_ujian');

        if (! $jenisUjian instanceof JenisUjian) {
            $jenisUjian = JenisUjian::find($this->route('jenis_ujian') ?? $this->route('id'));
        }

        $jenisUjianId = $jenisUjian?->id;

        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_ujian', 'nama')->ignore($jenisUjianId)],
            'bobot' => ['required', 'integer', 'min:1', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama jenis ujian wajib diisi.',
            'nama.max' => 'Nama jenis ujian maksimal 100 karakter.',
            'nama.unique' => 'Nama jenis ujian sudah terdaftar.',
            'bobot.required' => 'Bobot wajib diisi.',
            'bobot.integer' => 'Bobot harus berupa angka.',
            'bobot.min' => 'Bobot minimal 1.',
            'bobot.max' => 'Bobot maksimal 100.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }

    /**
     * Cek total bobot tidak melebihi 100% (exclude bobot jenis ujian ini sendiri).
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $this->bobot) {
                return;
            }

            $jenisUjian = $this->route('jenis_ujian');

            if (! $jenisUjian instanceof JenisUjian) {
                $jenisUjian = JenisUjian::find($this->route('jenis_ujian') ?? $this->route('id'));
            }

            if (! $jenisUjian) {
                return;
            }

            $totalLain = JenisUjian::where('id', '!=', $jenisUjian->id)->sum('bobot');
            $totalBaru = $totalLain + (int) $this->bobot;

            if ($totalBaru > 100) {
                $validator->errors()->add(
                    'bobot',
                    "Total bobot akan menjadi {$totalBaru}%. Maksimal 100%."
                );
            }
        });
    }
}
