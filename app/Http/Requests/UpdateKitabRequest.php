<?php

namespace App\Http\Requests;

use App\Models\Kitab;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKitabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Ambil kitab dari route. Support model binding atau id biasa.
        $kitab = $this->route('kitab');

        if (! $kitab instanceof Kitab) {
            $kitab = Kitab::find($this->route('kitab') ?? $this->route('id'));
        }

        $kitabId = $kitab?->id;

        return [
            'nama_kitab' => ['required', 'string', 'max:100', Rule::unique('kitab', 'nama_kitab')->ignore($kitabId)],
            'pengarang' => ['nullable', 'string', 'max:100'],
            'penerbit' => ['nullable', 'string', 'max:100'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'deskripsi' => ['nullable', 'string'],
            'mapel_ids' => ['nullable', 'array'],
            'mapel_ids.*' => ['exists:mata_pelajaran,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kitab.required' => 'Nama kitab wajib diisi.',
            'nama_kitab.max' => 'Nama kitab maksimal 100 karakter.',
            'nama_kitab.unique' => 'Nama kitab sudah terdaftar.',
            'pengarang.max' => 'Nama pengarang maksimal 100 karakter.',
            'penerbit.max' => 'Nama penerbit maksimal 100 karakter.',
            'tahun_terbit.integer' => 'Tahun terbit harus berupa angka.',
            'tahun_terbit.min' => 'Tahun terbit tidak valid.',
            'tahun_terbit.max' => 'Tahun terbit tidak valid.',
            'mapel_ids.array' => 'Mata pelajaran tidak valid.',
            'mapel_ids.*.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
        ];
    }
}
