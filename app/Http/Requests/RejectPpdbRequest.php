<?php

namespace App\Http\Requests;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;

class RejectPpdbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.max' => 'Alasan penolakan maksimal 500 karakter.',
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
                $message = $pendaftaran->status === 'diverifikasi'
                    ? 'Pendaftaran ini sudah diverifikasi, tidak bisa ditolak.'
                    : 'Pendaftaran ini sudah ditolak sebelumnya.';
                $validator->errors()->add('status', $message);
            }
        });
    }
}
