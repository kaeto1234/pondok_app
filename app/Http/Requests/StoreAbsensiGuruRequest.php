<?php

namespace App\Http\Requests;

use App\Models\AbsensiGuru;
use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\SantriTingkat;
use Illuminate\Foundation\Http\FormRequest;

class StoreAbsensiGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'in:hadir,sakit,izin,alpha'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'absensi' => ['nullable', 'array'],
            'absensi.*.status' => ['required_with:absensi', 'in:hadir,sakit,izin,alpha'],
            'absensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Tanggal tidak valid.',
            'status.required' => 'Status kehadiran wajib dipilih.',
            'status.in' => 'Status kehadiran tidak valid.',
            'absensi.*.status.required_with' => 'Status kehadiran santri wajib dipilih.',
            'absensi.*.status.in' => 'Status kehadiran santri tidak valid.',
            'absensi.*.keterangan.max' => 'Keterangan santri maksimal 255 karakter.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $jadwalId = $this->route('jadwalId') ?? $this->route('jadwal_id');

            if (! $jadwalId) {
                return;
            }

            // 1. Cek duplikat absensi guru
            $sudahAbsen = AbsensiGuru::where('jadwal_mengajar_id', $jadwalId)
                ->whereDate('tanggal', $this->tanggal)
                ->exists();

            if ($sudahAbsen) {
                $validator->errors()->add('tanggal', 'Absensi untuk jadwal ini pada tanggal tersebut sudah ada.');

                return;
            }

            // 2. Validasi key 'absensi' adalah santri_tingkat_id yang valid untuk tingkat jadwal ini
            if (empty($this->absensi)) {
                return;
            }

            $guru = Guru::where('user_id', session('user_id'))->first();
            $jadwal = JadwalMengajar::with('kurikulum')
                ->where('guru_id', $guru?->id)
                ->find($jadwalId);

            if (! $jadwal) {
                return;
            }

            $tingkatId = $jadwal->kurikulum->tingkat_diniyah_id;

            $validSantriIds = SantriTingkat::where('tingkat_id', $tingkatId)
                ->where('status', 'aktif')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->toArray();

            foreach (array_keys($this->absensi) as $key) {
                if (! in_array((int) $key, $validSantriIds, true)) {
                    $validator->errors()->add(
                        'absensi',
                        'Terdapat santri yang tidak valid untuk tingkat ini (ID: '.$key.').'
                    );
                }
            }
        });
    }
}
