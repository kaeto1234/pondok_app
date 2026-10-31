<?php

namespace App\Http\Requests;

use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\SantriTingkat;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNilaiRequest extends FormRequest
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
            'nilai' => ['required', 'array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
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
            'nilai.required' => 'Data nilai tidak boleh kosong.',
            'nilai.array' => 'Data nilai tidak valid.',
            'nilai.*.numeric' => 'Nilai harus berupa angka.',
            'nilai.*.min' => 'Nilai minimal 0.',
            'nilai.*.max' => 'Nilai maksimal 100.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('tanggal_ujian')) {
            $this->merge([
                'tanggal_ujian' => Carbon::parse($this->tanggal_ujian)->toDateString(),
            ]);
        }
    }

    /**
     * Pastikan semua santri_tingkat_id di 'nilai' benar-benar ada
     * di tingkat yang sesuai dengan jadwal ini.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $jadwalId = $this->jadwal_id;

            if (! $jadwalId) {
                return;
            }

            $guru = Guru::where('user_id', session('user_id'))->first();
            $jadwal = JadwalMengajar::with('kurikulum')
                ->where('guru_id', $guru?->id)
                ->find($jadwalId);

            if (! $jadwal) {
                return; // sudah ditangani Rule::exists
            }

            $tingkatId = $jadwal->kurikulum->tingkat_diniyah_id;

            // Valid IDs santri di tingkat ini
            $validSantriIds = SantriTingkat::where('tingkat_id', $tingkatId)
                ->where('status', 'aktif')
                ->pluck('id')
                ->toArray();

            foreach ($this->nilai ?? [] as $santriTingkatId => $value) {
                if (! in_array((int) $santriTingkatId, $validSantriIds, true)) {
                    $validator->errors()->add(
                        'nilai',
                        'Terdapat santri yang tidak valid untuk tingkat ini (ID: '.$santriTingkatId.').'
                    );
                }
            }
        });
    }
}
