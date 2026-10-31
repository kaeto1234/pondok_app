<?php

namespace App\Http\Requests;

use App\Models\Guru;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;

    public function rules(): array
    {
        $guru = $this->route('guru');

        if (! $guru instanceof Guru) {
            $guru = Guru::find($this->route('guru') ?? $this->route('id'));
        }

        $guruId = $guru?->id;
        $userId = $guru?->user_id;

        return [
            'nama_lengkap'  => ['required', 'string', 'max:100'],
            'nip'           => ['nullable', 'string', 'max:50', Rule::unique('guru', 'nip')->ignore($guruId)],
            'email'         => [
                'required', 'email',
                Rule::unique('users', 'email')->ignore($userId),
                Rule::unique('guru', 'email')->ignore($guruId),
            ],
            'username'      => ['required', 'string', Rule::unique('users', 'username')->ignore($userId)],
            'password'      => ['nullable', 'string', 'min:6'],
            'telepon'       => ['nullable', 'string', 'max:20'],
            'keahlian'      => ['nullable', 'string'],
            'tanggal_masuk' => ['nullable', 'date'],
            'is_active'     => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 100 karakter.',
            'nip.unique'            => 'NIP sudah terdaftar.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email sudah terdaftar.',
            'username.required'     => 'Username wajib diisi.',
            'username.unique'       => 'Username sudah digunakan.',
            'password.min'          => 'Password minimal 6 karakter.',
            'tanggal_masuk.date'    => 'Tanggal masuk tidak valid.',
        ];
    }
}