<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTingkatDiniyahRequest;
use App\Http\Requests\UpdateTingkatDiniyahRequest;
use App\Models\TingkatDiniyah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TingkatDiniyahController extends Controller
{
    public function index(Request $request)
    {
        $tingkatan = TingkatDiniyah::when($request->search, fn ($q) => $q
            ->where('nama_tingkat', 'like', '%'.$request->search.'%')
        )
            ->orderBy('urutan')
            ->get();

        return view('admin.tingkat-diniyah.index', compact('tingkatan'));
    }

    public function store(StoreTingkatDiniyahRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                TingkatDiniyah::create([
                    'nama_tingkat' => $request->nama_tingkat,
                    'urutan' => $request->urutan ?? ((int) TingkatDiniyah::max('urutan') + 1),
                    'is_active' => true,
                ]);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan tingkat: '.$e->getMessage())
                ->withInput();
        }

        return back()->with('success', 'Tingkat berhasil ditambahkan.');
    }

    public function update(UpdateTingkatDiniyahRequest $request, $id)
    {
        $tingkat = TingkatDiniyah::findOrFail($id);

        try {
            $tingkat->update([
                'nama_tingkat' => $request->nama_tingkat,
                'urutan' => $request->urutan ?? $tingkat->urutan,
                'is_active' => $request->has('is_active')
                    ? $request->boolean('is_active')
                    : $tingkat->is_active,
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update tingkat: '.$e->getMessage())
                ->withInput();
        }

        return back()->with('success', 'Tingkat berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $tingkat = TingkatDiniyah::findOrFail($id);

        if ($tingkat->santriTingkat()->count() > 0) {
            return back()->with('error', 'Tidak bisa menghapus tingkat yang sudah memiliki data santri.');
        }

        if ($tingkat->kurikulum()->count() > 0) {
            return back()->with('error', 'Tidak bisa menghapus tingkat yang sudah memiliki kurikulum.');
        }

        try {
            $tingkat->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus tingkat: '.$e->getMessage());
        }

        return back()->with('success', 'Tingkat berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $tingkatan = TingkatDiniyah::onlyTrashed()
            ->when($request->search, fn ($q) => $q
                ->where('nama_tingkat', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tingkat-diniyah.trash', compact('tingkatan'));
    }

    public function restore($id)
    {
        $tingkat = TingkatDiniyah::onlyTrashed()->findOrFail($id);
        $tingkat->restore();

        return back()->with('success', 'Tingkat berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $tingkat = TingkatDiniyah::onlyTrashed()->findOrFail($id);

        if (
            $tingkat->santriTingkat()->count() > 0 ||
            $tingkat->kurikulum()->count() > 0
        ) {
            return back()->with('error', 'Tidak dapat menghapus permanen karena masih memiliki data terkait (santri atau kurikulum).');
        }

        try {
            $tingkat->forceDelete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Tingkat berhasil dihapus permanen.');
    }
}
