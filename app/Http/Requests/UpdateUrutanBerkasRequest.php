<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUrutanBerkasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'urutan' => ['required', 'array'],
            'urutan.*' => ['required', 'integer', 'exists:berkas_tahun_ajaran,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'urutan.required' => 'Data urutan wajib dikirim.',
            'urutan.array' => 'Data urutan tidak valid.',
            'urutan.*.required' => 'ID berkas tidak boleh kosong.',
            'urutan.*.integer' => 'ID berkas harus berupa angka.',
            'urutan.*.exists' => 'Berkas tidak ditemukan.',
        ];
    }
}
