<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMataPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_mapel' => ['required', 'string', 'max:100', Rule::unique('mata_pelajaran', 'nama_mapel')],
            'deskripsi'  => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mapel.max'      => 'Nama mata pelajaran maksimal 100 karakter.',
            'nama_mapel.unique'   => 'Nama mata pelajaran sudah terdaftar.',
        ];
    }
}