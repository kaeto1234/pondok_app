<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKitabRequest;
use App\Http\Requests\UpdateKitabRequest;
use App\Models\Kitab;
use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KitabController extends Controller
{
    public function index(Request $request)
    {
        $kitab = Kitab::with('mataPelajaran')
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_kitab', 'like', '%'.$request->search.'%')
                        ->orWhere('pengarang', 'like', '%'.$request->search.'%');
                })
            )
            ->orderBy('nama_kitab')
            ->paginate(15)
            ->withQueryString();

        $mapelList = MataPelajaran::where('is_active', true)->orderBy('nama_mapel')->get();

        return view('admin.kitab.index', compact('kitab', 'mapelList'));
    }

    public function store(StoreKitabRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $kitab = Kitab::create($request->only([
                    'nama_kitab', 'pengarang', 'penerbit', 'tahun_terbit', 'deskripsi',
                ]));

                if ($request->filled('mapel_ids')) {
                    $kitab->mataPelajaran()->sync($request->mapel_ids);
                }
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan kitab: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.kitab.index')
            ->with('success', 'Kitab berhasil ditambahkan.');
    }

    public function update(UpdateKitabRequest $request, $id)
    {
        $kitab = Kitab::findOrFail($id);

        try {
            DB::transaction(function () use ($request, $kitab) {
                $kitab->update($request->only([
                    'nama_kitab', 'pengarang', 'penerbit', 'tahun_terbit', 'deskripsi',
                ]));

                $kitab->mataPelajaran()->sync($request->mapel_ids ?? []);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update kitab: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.kitab.index')
            ->with('success', 'Kitab berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $kitab = Kitab::findOrFail($id);
        // Jangan detach dulu, biar relasi tetap ada saat di-restore
        $kitab->delete(); // Soft delete

        return redirect()->route('admin.kitab.index')
            ->with('success', 'Kitab berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $kitab = Kitab::onlyTrashed()
            ->with('mataPelajaran')
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_kitab', 'like', '%'.$request->search.'%')
                        ->orWhere('pengarang', 'like', '%'.$request->search.'%');
                })
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.kitab.trash', compact('kitab'));
    }

    public function restore($id)
    {
        $kitab = Kitab::onlyTrashed()->findOrFail($id);
        $kitab->restore();

        return back()->with('success', 'Data kitab berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $kitab = Kitab::onlyTrashed()->findOrFail($id);

        try {
            DB::transaction(function () use ($kitab) {
                $kitab->mataPelajaran()->detach();
                $kitab->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Data kitab berhasil dihapus permanen.');
    }
}
