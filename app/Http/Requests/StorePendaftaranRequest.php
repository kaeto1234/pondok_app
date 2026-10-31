<?php

namespace App\Http\Requests;

use App\Models\BerkasTahunAjaran;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:50'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['nullable', 'string'],
            'asal_sekolah' => ['nullable', 'string', 'max:100'],
            'nama_ayah' => ['nullable', 'string', 'max:100'],
            'pekerjaan_ayah' => ['nullable', 'string', 'max:100'],
            'nama_ibu' => ['nullable', 'string', 'max:100'],
            'pekerjaan_ibu' => ['nullable', 'string', 'max:100'],
            'nama_orang_tua' => ['nullable', 'string', 'max:100'],
            'telepon_orang_tua' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pendaftaran', 'email')],
        ];

        // Validasi dinamis untuk setiap berkas wajib/opsional
        $tahunAjaran = TahunAjaran::where('is_active', true)->first();

        if ($tahunAjaran) {
            $berkasList = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaran->id)->get();

            foreach ($berkasList as $berkas) {
                $rules['berkas_'.$berkas->id] = [
                    $berkas->is_wajib ? 'required' : 'nullable',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
                    'max:2048',
                ];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan untuk pendaftaran lain.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'berkas_*.required' => 'Berkas ini wajib diunggah.',
            'berkas_*.mimes' => 'Format berkas harus PDF, JPG, atau PNG.',
            'berkas_*.max' => 'Ukuran berkas maksimal 2 MB.',
        ];
    }
}
