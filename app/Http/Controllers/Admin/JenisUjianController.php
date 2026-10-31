<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJenisUjianRequest;
use App\Http\Requests\UpdateJenisUjianRequest;
use App\Models\JenisUjian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JenisUjianController extends Controller
{
    public function index(Request $request)
    {
        $jenisUjian = JenisUjian::withCount('nilai')
            ->when($request->search, fn ($q) => $q
                ->where('nama', 'like', '%'.$request->search.'%')
            )
            ->orderBy('id')
            ->get();

        $totalBobot = JenisUjian::sum('bobot');

        return view('admin.jenis-ujian.index', compact('jenisUjian', 'totalBobot'));
    }

    public function store(StoreJenisUjianRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                // Lock tabel untuk cegah race condition bobot
                $totalBaru = JenisUjian::lockForUpdate()->sum('bobot') + (int) $request->bobot;

                if ($totalBaru > 100) {
                    throw new \RuntimeException("Total bobot akan menjadi {$totalBaru}%. Maksimal 100%.");
                }

                JenisUjian::create([
                    'nama' => $request->nama,
                    'bobot' => $request->bobot,
                    'keterangan' => $request->keterangan,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan jenis ujian: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.jenis-ujian.index')
            ->with('success', 'Jenis ujian berhasil ditambahkan.');
    }

    public function update(UpdateJenisUjianRequest $request, $id)
    {
        $jenisUjian = JenisUjian::findOrFail($id);

        try {
            DB::transaction(function () use ($request, $jenisUjian) {
                $totalLain = JenisUjian::where('id', '!=', $jenisUjian->id)
                    ->lockForUpdate()
                    ->sum('bobot');

                $totalBaru = $totalLain + (int) $request->bobot;

                if ($totalBaru > 100) {
                    throw new \RuntimeException("Total bobot akan menjadi {$totalBaru}%. Maksimal 100%.");
                }

                $jenisUjian->update([
                    'nama' => $request->nama,
                    'bobot' => $request->bobot,
                    'keterangan' => $request->keterangan,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update jenis ujian: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.jenis-ujian.index')
            ->with('success', 'Jenis ujian berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $jenisUjian = JenisUjian::withCount('nilai')->findOrFail($id);

        if ($jenisUjian->nilai_count > 0) {
            return back()->with('error', 'Jenis ujian ini tidak dapat dihapus karena sudah digunakan di data nilai.');
        }

        try {
            $jenisUjian->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus jenis ujian: '.$e->getMessage());
        }

        return redirect()->route('admin.jenis-ujian.index')
            ->with('success', 'Jenis ujian berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $jenisUjian = JenisUjian::onlyTrashed()
            ->when($request->search, fn ($q) => $q
                ->where('nama', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.jenis-ujian.trash', compact('jenisUjian'));
    }

    public function restore($id)
    {
        $jenisUjian = JenisUjian::onlyTrashed()->findOrFail($id);
        $jenisUjian->restore();

        return back()->with('success', 'Jenis ujian berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $jenisUjian = JenisUjian::onlyTrashed()->withCount('nilai')->findOrFail($id);

        // Cegah hapus permanen kalau masih ada nilai terkait
        if ($jenisUjian->nilai_count > 0) {
            return back()->with('error', 'Tidak dapat menghapus permanen karena masih digunakan di data nilai.');
        }

        try {
            $jenisUjian->forceDelete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Jenis ujian berhasil dihapus permanen.');
    }
}
