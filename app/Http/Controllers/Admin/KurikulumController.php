<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKurikulumRequest;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Models\TingkatDiniyah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KurikulumController extends Controller
{
    public function index(Request $request)
    {
        $tahunAjaranList = TahunAjaran::orderBy('nama_tahun', 'desc')->get();
        $tahunAjaranAktif = TahunAjaran::where('is_active', true)->first();
        $selectedTahun = $request->tahun_ajaran_id ?? $tahunAjaranAktif?->id;

        $tingkatan = TingkatDiniyah::where('is_active', true)->orderBy('urutan')->get();
        $mapelList = MataPelajaran::where('is_active', true)->orderBy('nama_mapel')->get();

        $kurikulum = collect(); // default kosong

        if ($selectedTahun) {
            $kurikulum = Kurikulum::with(['tingkatDiniyah', 'mataPelajaran'])
                ->where('tahun_ajaran_id', $selectedTahun)
                ->when($request->search, fn ($q) => $q
                    ->whereHas('mataPelajaran', fn ($sub) => $sub
                        ->where('nama_mapel', 'like', '%'.$request->search.'%')
                    )
                )
                ->orderBy('tingkat_diniyah_id')
                ->orderBy('urutan')
                ->get()
                ->groupBy('tingkat_diniyah_id');
        }

        return view('admin.kurikulum.index', compact(
            'tahunAjaranList', 'selectedTahun', 'tingkatan', 'mapelList', 'kurikulum'
        ));
    }

    public function store(StoreKurikulumRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $urutan = (int) Kurikulum::where('tahun_ajaran_id', $request->tahun_ajaran_id)
                    ->where('tingkat_diniyah_id', $request->tingkat_diniyah_id)
                    ->max('urutan') + 1;

                Kurikulum::create([
                    'tahun_ajaran_id' => $request->tahun_ajaran_id,
                    'tingkat_diniyah_id' => $request->tingkat_diniyah_id,
                    'mata_pelajaran_id' => $request->mata_pelajaran_id,
                    'urutan' => $urutan,
                    'is_active' => true,
                ]);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan kurikulum: '.$e->getMessage())
                ->withInput();
        }

        return back()->with('success', 'Kurikulum berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        $kurikulum = Kurikulum::findOrFail($id);

        if ($kurikulum->jadwalMengajar()->count() > 0) {
            return back()->with('error', 'Tidak bisa menghapus kurikulum yang sudah memiliki jadwal mengajar.');
        }

        $kurikulum->delete();

        return back()->with('success', 'Kurikulum berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $kurikulum = Kurikulum::onlyTrashed()
            ->with(['tahunAjaran', 'tingkatDiniyah', 'mataPelajaran'])
            ->when($request->search, fn ($q) => $q
                ->whereHas('mataPelajaran', fn ($sub) => $sub
                    ->where('nama_mapel', 'like', '%'.$request->search.'%')
                )
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.kurikulum.trash', compact('kurikulum'));
    }

    public function restore($id)
    {
        $kurikulum = Kurikulum::onlyTrashed()->findOrFail($id);
        $kurikulum->restore();

        return back()->with('success', 'Kurikulum berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $kurikulum = Kurikulum::onlyTrashed()->findOrFail($id);

        try {
            // jadwal_mengajar otomatis terhapus karena onDelete('cascade')
            DB::transaction(function () use ($kurikulum) {
                $kurikulum->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Kurikulum berhasil dihapus permanen.');
    }
}
