<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTahunAjaranRequest;
use App\Http\Requests\UpdateTahunAjaranRequest;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TahunAjaranController extends Controller
{
    public function index(Request $request)
    {
        $tahunAjaran = TahunAjaran::when($request->search, fn ($q) => $q
            ->where('nama_tahun', 'like', '%'.$request->search.'%')
        )
            ->orderBy('nama_tahun', 'desc')
            ->get();

        return view('admin.tahun-ajaran.index', compact('tahunAjaran'));
    }

    public function store(StoreTahunAjaranRequest $request)
    {
        try {
            TahunAjaran::create($request->only([
                'nama_tahun', 'tanggal_mulai', 'tanggal_selesai',
            ]));
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan tahun ajaran: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(UpdateTahunAjaranRequest $request, $id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);

        try {
            $tahunAjaran->update($request->only([
                'nama_tahun', 'tanggal_mulai', 'tanggal_selesai',
            ]));
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update tahun ajaran: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Tahun ajaran berhasil diupdate.');
    }

    public function destroy($id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);

        if ($tahunAjaran->is_active) {
            return back()->with('error', 'Tidak dapat menghapus tahun ajaran yang sedang aktif.');
        }

        if ($tahunAjaran->pendaftaran()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus tahun ajaran yang sudah memiliki data pendaftaran.');
        }

        try {
            $tahunAjaran->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus tahun ajaran: '.$e->getMessage());
        }

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Tahun ajaran berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function setActive($id)
    {
        try {
            DB::transaction(function () use ($id) {
                // Pastikan tahun ajaran ada (sebelum deactivate semua)
                $tahunAjaran = TahunAjaran::findOrFail($id);

                TahunAjaran::query()->update(['is_active' => false]);
                $tahunAjaran->update(['is_active' => true]);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengaktifkan tahun ajaran: '.$e->getMessage());
        }

        $tahunAjaran = TahunAjaran::find($id);

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('success', 'Tahun ajaran '.$tahunAjaran->nama_tahun.' diaktifkan.');
    }

    public function trash(Request $request)
    {
        $tahunAjaran = TahunAjaran::onlyTrashed()
            ->when($request->search, fn ($q) => $q
                ->where('nama_tahun', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tahun-ajaran.trash', compact('tahunAjaran'));
    }

    public function restore($id)
    {
        $tahunAjaran = TahunAjaran::onlyTrashed()->findOrFail($id);
        $tahunAjaran->restore();

        return back()->with('success', 'Tahun ajaran berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $tahunAjaran = TahunAjaran::onlyTrashed()->findOrFail($id);

        // Cek relasi yang masih terkait
        if (
            $tahunAjaran->pendaftaran()->count() > 0 ||
            $tahunAjaran->berkasTahunAjaran()->count() > 0 ||
            $tahunAjaran->kurikulum()->count() > 0 ||
            $tahunAjaran->jadwalMengajar()->count() > 0 ||
            $tahunAjaran->santriTingkat()->count() > 0
        ) {
            return back()->with('error', 'Tidak dapat menghapus permanen karena masih memiliki data terkait (pendaftaran, berkas, kurikulum, jadwal, atau santri tingkat).');
        }

        try {
            $tahunAjaran->forceDelete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Tahun ajaran berhasil dihapus permanen.');
    }
}
