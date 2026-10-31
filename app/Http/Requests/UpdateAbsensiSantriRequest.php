<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAbsensiSantriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'absensi' => ['required', 'array'],
            'absensi.*.status' => ['required', 'in:hadir,sakit,izin,alpha'],
            'absensi.*.keterangan' => ['nullable', 'string', 'max:255'],
            'tambahan' => ['nullable', 'array'],
            'tambahan.*.santri_tingkat_id' => ['required_with:tambahan', 'exists:santri_tingkat,id'],
            'tambahan.*.status' => ['required_with:tambahan', 'in:hadir,sakit,izin,alpha'],
            'tambahan.*.keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'absensi.required' => 'Data absensi tidak boleh kosong.',
            'absensi.array' => 'Data absensi tidak valid.',
            'absensi.*.status.required' => 'Status kehadiran santri wajib dipilih.',
            'absensi.*.status.in' => 'Status kehadiran santri tidak valid.',
            'absensi.*.keterangan.max' => 'Keterangan santri maksimal 255 karakter.',
            'tambahan.*.santri_tingkat_id.required_with' => 'Data santri tambahan tidak lengkap.',
            'tambahan.*.santri_tingkat_id.exists' => 'Santri tambahan tidak ditemukan.',
            'tambahan.*.status.required_with' => 'Status kehadiran santri tambahan wajib dipilih.',
            'tambahan.*.status.in' => 'Status kehadiran santri tambahan tidak valid.',
            'tambahan.*.keterangan.max' => 'Keterangan santri tambahan maksimal 255 karakter.',
        ];
    }
}
