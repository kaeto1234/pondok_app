<?php

namespace App\Http\Requests;

use App\Models\TingkatDiniyah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTingkatDiniyahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tingkat = $this->route('tingkat_diniyah');

        if (! $tingkat instanceof TingkatDiniyah) {
            $tingkat = TingkatDiniyah::find($this->route('tingkat_diniyah') ?? $this->route('id'));
        }

        $tingkatId = $tingkat?->id;

        return [
            'nama_tingkat' => ['required', 'string', 'max:50', Rule::unique('tingkat_diniyah', 'nama_tingkat')->ignore($tingkatId)],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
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
