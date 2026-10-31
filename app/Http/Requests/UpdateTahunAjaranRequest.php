<?php

namespace App\Http\Requests;

use App\Models\TahunAjaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tahunAjaran = $this->route('tahun_ajaran');

        if (! $tahunAjaran instanceof TahunAjaran) {
            $tahunAjaran = TahunAjaran::find($this->route('tahun_ajaran') ?? $this->route('id'));
        }

        $tahunAjaranId = $tahunAjaran?->id;

        return [
            'nama_tahun' => ['required', 'string', 'max:20', Rule::unique('tahun_ajaran', 'nama_tahun')->ignore($tahunAjaranId)],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_tahun.required' => 'Nama tahun ajaran wajib diisi.',
            'nama_tahun.max' => 'Nama tahun ajaran maksimal 20 karakter.',
            'nama_tahun.unique' => 'Nama tahun ajaran sudah terdaftar.',
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
