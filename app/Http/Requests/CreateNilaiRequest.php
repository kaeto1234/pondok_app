<?php

namespace App\Http\Requests;

use App\Models\Guru;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jadwal_id' => [
                'required',
                Rule::exists('jadwal_mengajar', 'id')->where(function ($query) {
                    $guru = Guru::where('user_id', session('user_id'))->first();
                    $query->where('guru_id', $guru?->id ?? 0);
                }),
            ],
            'jenis_ujian_id' => ['required', 'exists:jenis_ujian,id'],
            'tanggal_ujian' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'jadwal_id.required' => 'Jadwal wajib dipilih.',
            'jadwal_id.exists' => 'Jadwal tidak ditemukan atau bukan milik Anda.',
            'jenis_ujian_id.required' => 'Jenis ujian wajib dipilih.',
            'jenis_ujian_id.exists' => 'Jenis ujian tidak ditemukan.',
            'tanggal_ujian.required' => 'Tanggal ujian wajib diisi.',
            'tanggal_ujian.date' => 'Tanggal ujian tidak valid.',
        ];
    }

    /**
     * Normalisasi tanggal ke format Y-m-d sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('tanggal_ujian')) {
            $this->merge([
                'tanggal_ujian' => Carbon::parse($this->tanggal_ujian)->toDateString(),
            ]);
        }
    }
}
