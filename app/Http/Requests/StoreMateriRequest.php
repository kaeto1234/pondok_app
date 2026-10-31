<?php

namespace App\Http\Requests;

use App\Models\Guru;
use App\Models\JadwalMengajar;
use Illuminate\Foundation\Http\FormRequest;

class StoreMateriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'mapel_id' => ['nullable', 'exists:mata_pelajaran,id'],
            'tingkat_id' => ['nullable', 'exists:tingkat_diniyah,id'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul materi wajib diisi.',
            'judul.max' => 'Judul materi maksimal 200 karakter.',
            'mapel_id.exists' => 'Mata pelajaran tidak ditemukan.',
            'tingkat_id.exists' => 'Tingkat diniyah tidak ditemukan.',
            'file.required' => 'File materi wajib diunggah.',
            'file.file' => 'File tidak valid.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG.',
        ];
    }

    /**
     * Pastikan guru hanya bisa upload materi untuk mapel & tingkat yang dia ajar.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $guru = Guru::where('user_id', session('user_id'))->first();

            if (! $guru) {
                $validator->errors()->add('guru', 'Data guru tidak ditemukan.');

                return;
            }

            // Ambil kombinasi mapel & tingkat yang diajar guru
            $jadwal = JadwalMengajar::with(['kurikulum'])
                ->where('guru_id', $guru->id)
                ->where('is_active', true)
                ->get();

            $mapelIds = $jadwal->pluck('kurikulum.mata_pelajaran_id')->unique()->filter();
            $tingkatIds = $jadwal->pluck('kurikulum.tingkat_diniyah_id')->unique()->filter();

            if ($this->filled('mapel_id') && ! $mapelIds->contains($this->mapel_id)) {
                $validator->errors()->add('mapel_id', 'Anda tidak mengajar mata pelajaran ini.');
            }

            if ($this->filled('tingkat_id') && ! $tingkatIds->contains($this->tingkat_id)) {
                $validator->errors()->add('tingkat_id', 'Anda tidak mengajar di tingkat ini.');
            }
        });
    }
}
