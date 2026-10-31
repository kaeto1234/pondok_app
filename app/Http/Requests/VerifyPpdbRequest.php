<?php

namespace App\Http\Requests;

use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class VerifyPpdbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $pendaftaran = Pendaftaran::find($this->route('id'));

            if (! $pendaftaran) {
                $validator->errors()->add('id', 'Data pendaftaran tidak ditemukan.');

                return;
            }

            if ($pendaftaran->status !== 'pending') {
                $validator->errors()->add('status', 'Data ini sudah diproses sebelumnya.');
            }

            if (empty($pendaftaran->email)) {
                $validator->errors()->add('email', 'Email wali santri tidak ditemukan. Pastikan pendaftar mengisi email.');
            } elseif (User::where('email', $pendaftaran->email)->exists()) {
                $validator->errors()->add('email', 'Email ini sudah terdaftar sebagai akun. Hubungi pendaftar untuk menggunakan email lain.');
            }
        });
    }
}
