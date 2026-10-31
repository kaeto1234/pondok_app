<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMataPelajaranRequest;
use App\Http\Requests\UpdateMataPelajaranRequest;
use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MataPelajaranController extends Controller
{
    public function index(Request $request)
    {
        $mapel = MataPelajaran::when($request->search, fn ($q) => $q
            ->where('nama_mapel', 'like', '%'.$request->search.'%')
        )
            ->orderBy('nama_mapel')
            ->get();

        return view('admin.mata-pelajaran.index', compact('mapel'));
    }

    public function store(StoreMataPelajaranRequest $request)
    {
        try {
            MataPelajaran::create([
                'nama_mapel' => $request->nama_mapel,
                'deskripsi' => $request->deskripsi,
                'is_active' => true,
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan mata pelajaran: '.$e->getMessage())
                ->withInput();
        }

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(UpdateMataPelajaranRequest $request, $id)
    {
        $mapel = MataPelajaran::findOrFail($id);

        try {
            $mapel->update([
                'nama_mapel' => $request->nama_mapel,
                'deskripsi' => $request->deskripsi,
                'is_active' => $request->has('is_active')
                    ? $request->boolean('is_active')
                    : $mapel->is_active,
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update mata pelajaran: '.$e->getMessage())
                ->withInput();
        }

        return back()->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $mapel = MataPelajaran::findOrFail($id);

        if ($mapel->kurikulum()->count() > 0) {
            return back()->with('error', 'Tidak bisa menghapus mapel yang sudah ada di kurikulum.');
        }

        $mapel->delete();

        return back()->with('success', 'Mata pelajaran berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $mapel = MataPelajaran::onlyTrashed()
            ->when($request->search, fn ($q) => $q
                ->where('nama_mapel', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.mata-pelajaran.trash', compact('mapel'));
    }

    public function restore($id)
    {
        $mapel = MataPelajaran::onlyTrashed()->findOrFail($id);
        $mapel->restore();

        return back()->with('success', 'Mata pelajaran berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $mapel = MataPelajaran::onlyTrashed()->findOrFail($id);

        if ($mapel->kurikulum()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus permanen karena masih digunakan di kurikulum.');
        }

        try {
            DB::transaction(function () use ($mapel) {
                $mapel->kitab()->detach(); // explicit, walau cascade sudah handle
                $mapel->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Mata pelajaran berhasil dihapus permanen.');
    }
}
