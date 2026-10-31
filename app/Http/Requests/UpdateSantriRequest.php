<?php

namespace App\Http\Requests;

use App\Models\Santri;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSantriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $santri = $this->route('santri');

        if (! $santri instanceof Santri) {
            $santri = Santri::find($this->route('santri') ?? $this->route('id'));
        }

        $santriId = $santri?->id;

        return [
            'nis' => ['required', 'string', 'max:20', Rule::unique('santri', 'nis')->ignore($santriId)],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:50'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['nullable', 'string'],
            'telepon' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:aktif,lulus,keluar'],
            'tingkat_id' => ['nullable', 'exists:tingkat_diniyah,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
            'tingkat_id.exists' => 'Tingkat yang dipilih tidak ditemukan.',
        ];
    }
}
