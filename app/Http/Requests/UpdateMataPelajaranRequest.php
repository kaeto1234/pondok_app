<?php

namespace App\Http\Requests;

use App\Models\MataPelajaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMataPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mapel = $this->route('mata_pelajaran');

        if (! $mapel instanceof MataPelajaran) {
            $mapel = MataPelajaran::find($this->route('mata_pelajaran') ?? $this->route('id'));
        }

        $mapelId = $mapel?->id;

        return [
            'nama_mapel' => ['required', 'string', 'max:100', Rule::unique('mata_pelajaran', 'nama_mapel')->ignore($mapelId)],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mapel.max' => 'Nama mata pelajaran maksimal 100 karakter.',
            'nama_mapel.unique' => 'Nama mata pelajaran sudah terdaftar.',
        ];
    }
}
