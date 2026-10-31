<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTingkatDiniyahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_tingkat' => ['required', 'string', 'max:50', Rule::unique('tingkat_diniyah', 'nama_tingkat')],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_tingkat.required' => 'Nama tingkat wajib diisi.',
            'nama_tingkat.max' => 'Nama tingkat maksimal 50 karakter.',
            'nama_tingkat.unique' => 'Nama tingkat sudah terdaftar.',
            'urutan.integer' => 'Urutan harus berupa angka.',
            'urutan.min' => 'Urutan tidak boleh negatif.',
        ];
    }
}
