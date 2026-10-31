<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('guru', 'nip')],
            'email' => ['required', 'email', Rule::unique('users', 'email'), Rule::unique('guru', 'email')],
            'username' => ['required', 'string', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:6'],
            'telepon' => ['nullable', 'string', 'max:20'],
            'keahlian' => ['nullable', 'string'],
            'tanggal_masuk' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'nip.unique' => 'NIP sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'tanggal_masuk.date' => 'Tanggal masuk tidak valid.',
        ];
    }
}
