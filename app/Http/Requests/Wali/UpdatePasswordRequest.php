<?php

namespace App\Http\Requests\Wali;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password_lama' => [
                'required', 'string',
                function ($attribute, $value, $fail) {
                    $user = User::find(session('user_id'));

                    if (! $user || ! Hash::check($value, $user->password)) {
                        $fail('Password lama tidak sesuai.');
                    }
                },
            ],
            'password_baru' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        session()->flash('tab', 'password');

        parent::failedValidation($validator);
    }
}
