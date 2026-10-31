<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CekStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'no_pendaftaran' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_pendaftaran.required' => 'Nomor pendaftaran wajib diisi.',
        ];
    }
}