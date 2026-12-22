<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSantriRequest;
use App\Models\Santri;
use App\Models\SantriTingkat;
use App\Models\TahunAjaran;
use App\Models\TingkatDiniyah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SantriController extends Controller
{
    public function index(Request $request)
    {
        $santri = Santri::with(['santriTingkat.tingkat'])
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_lengkap', 'like', '%'.$request->search.'%')
                        ->orWhere('nis', 'like', '%'.$request->search.'%');
                })
            )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $tingkatList = TingkatDiniyah::where('is_active', true)->orderBy('urutan')->get();

        return view('admin.santri.index', compact('santri', 'tingkatList'));
    }

    public function show($id)
    {
        $santri = Santri::with([
            'santriTingkat.tingkat',
            'santriTingkat.tahunAjaran',
            'orangTua.user',
            'pendaftaran',
        ])->findOrFail($id);

        return view('admin.santri.show', compact('santri'));
    }

    public function edit($id)
    {
        $santri = Santri::with('santriTingkat.tingkat')->findOrFail($id);
        $tingkatList = TingkatDiniyah::where('is_active', true)->orderBy('urutan')->get();
        $tahunAjaranAktif = TahunAjaran::where('is_active', true)->first();

        return view('admin.santri.edit', compact('santri', 'tingkatList', 'tahunAjaranAktif'));
    }

    public function update(UpdateSantriRequest $request, $id)
    {
        $santri = Santri::findOrFail($id);

        try {
            DB::transaction(function () use ($request, $santri) {
                $santri->update($request->only([
                    'nis', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir',
                    'jenis_kelamin', 'alamat', 'telepon', 'status',
                ]));

                $tahunAjaran = TahunAjaran::where('is_active', true)->first();
                $statusSantri = $santri->status;
                $tanggalSelesai = in_array($statusSantri, ['lulus', 'keluar', 'pindah'])
                    ? now()->toDateString()
                    : null;

                if ($tahunAjaran) {
                    if ($request->filled('tingkat_id')) {
                        $santriTingkat = SantriTingkat::firstOrNew([
                            'santri_id'       => $santri->id,
                            'tahun_ajaran_id' => $tahunAjaran->id,
                        ]);

                        $santriTingkat->tingkat_id      = $request->tingkat_id;
                        $santriTingkat->status          = $statusSantri;
                        $santriTingkat->tanggal_selesai = $tanggalSelesai;

                        if (! $santriTingkat->exists) {
                            $santriTingkat->tanggal_mulai = now()->toDateString();
                        }

                        $santriTingkat->save();
                    } elseif ($statusSantri !== 'aktif') {
                        SantriTingkat::where('santri_id', $santri->id)
                            ->where('tahun_ajaran_id', $tahunAjaran->id)
                            ->update([
                                'status'          => $statusSantri,
                                'tanggal_selesai' => $tanggalSelesai,
                            ]);
                    }
                }
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update santri: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.santri.show', $santri->id)
            ->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $santri = Santri::findOrFail($id);

        if ($santri->status === 'aktif') {
            return back()->with('error', 'Tidak bisa menghapus santri yang masih aktif.');
        }

        $santri->delete();

        return redirect()->route('admin.santri.index')
            ->with('success', 'Data santri berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $santri = Santri::onlyTrashed()
            ->with(['santriTingkat.tingkat'])
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_lengkap', 'like', '%'.$request->search.'%')
                        ->orWhere('nis', 'like', '%'.$request->search.'%');
                })
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.santri.trash', compact('santri'));
    }

    public function restore($id)
    {
        $santri = Santri::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($santri) {
            $santri->restore();

            if ($santri->status !== 'aktif') {
                SantriTingkat::where('santri_id', $santri->id)
                    ->where('status', 'aktif')
                    ->update([
                        'status'          => $santri->status,
                        'tanggal_selesai' => now()->toDateString(),
                    ]);
            }
        });

        return back()->with('success', 'Data santri berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $santri = Santri::onlyTrashed()->findOrFail($id);

        try {
            DB::transaction(function () use ($santri) {
                foreach ($santri->orangTua as $ortu) {
                    if ($ortu->user) {
                        $ortu->user->forceDelete();
                    }
                }

                $santri->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Data santri berhasil dihapus permanen.');
    }
}