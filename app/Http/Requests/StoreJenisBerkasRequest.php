<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJenisBerkasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_berkas', 'nama')],
            'tipe_file' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9]+(,[a-z0-9]+)*$/i'],
            'ukuran_maksimal' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama jenis berkas wajib diisi.',
            'nama.max' => 'Nama jenis berkas maksimal 100 karakter.',
            'nama.unique' => 'Nama jenis berkas sudah terdaftar.',
            'tipe_file.max' => 'Tipe file maksimal 50 karakter.',
            'tipe_file.regex' => 'Format tipe file harus berupa daftar ekstensi dipisah koma, contoh: pdf,jpg,png.',
            'ukuran_maksimal.integer' => 'Ukuran maksimal harus berupa angka.',
            'ukuran_maksimal.min' => 'Ukuran maksimal minimal 1 KB.',
        ];
    }
}
