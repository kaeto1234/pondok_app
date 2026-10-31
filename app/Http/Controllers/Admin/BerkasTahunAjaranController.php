<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBerkasTahunAjaranRequest;
use App\Http\Requests\UpdateBerkasTahunAjaranRequest;
use App\Http\Requests\UpdateUrutanBerkasRequest;
use App\Models\BerkasTahunAjaran;
use App\Models\JenisBerkas;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class BerkasTahunAjaranController extends Controller
{
    public function index($tahunAjaranId)
    {
        $tahunAjaran = TahunAjaran::findOrFail($tahunAjaranId);

        $berkasList = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaranId)
            ->with('jenisBerkas')
            ->orderBy('urutan')
            ->get();

        $semuaJenisBerkas = JenisBerkas::orderBy('nama')->get();

        return view('admin.berkas-tahun-ajaran.index', compact(
            'tahunAjaran', 'berkasList', 'semuaJenisBerkas'
        ));
    }

    public function store(StoreBerkasTahunAjaranRequest $request, $tahunAjaranId)
    {
        try {
            DB::transaction(function () use ($request, $tahunAjaranId) {
                // Urutan otomatis kalau tidak dikirim
                $urutan = $request->filled('urutan')
                    ? $request->urutan
                    : (int) BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaranId)->max('urutan') + 1;

                BerkasTahunAjaran::create([
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'jenis_berkas_id' => $request->jenis_berkas_id,
                    'is_wajib' => $request->has('is_wajib') ? $request->boolean('is_wajib') : true,
                    'urutan' => $urutan,
                ]);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan berkas: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.berkas-tahun-ajaran.index', $tahunAjaranId)
            ->with('success', 'Berkas berhasil ditambahkan ke tahun ajaran ini.');
    }

    public function update(UpdateBerkasTahunAjaranRequest $request, $tahunAjaranId, $id)
    {
        $berkas = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('id', $id)
            ->firstOrFail();

        try {
            $berkas->update([
                'is_wajib' => $request->has('is_wajib')
                    ? $request->boolean('is_wajib')
                    : $berkas->is_wajib,
                'urutan' => $request->filled('urutan')
                    ? $request->urutan
                    : $berkas->urutan,
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update berkas: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.berkas-tahun-ajaran.index', $tahunAjaranId)
            ->with('success', 'Berkas berhasil diupdate.');
    }

    public function destroy($tahunAjaranId, $id)
    {
        $berkas = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('id', $id)
            ->firstOrFail();

        // Cegah hapus kalau sudah ada pendaftar yang upload
        if ($berkas->fileBerkasPendaftaran()->count() > 0) {
            return back()->with('error', 'Tidak bisa menghapus berkas ini karena sudah ada pendaftar yang mengunggahnya.');
        }

        try {
            $berkas->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus berkas: '.$e->getMessage());
        }

        return redirect()->route('admin.berkas-tahun-ajaran.index', $tahunAjaranId)
            ->with('success', 'Berkas berhasil dihapus dari tahun ajaran ini.');
    }

    public function updateUrutan(UpdateUrutanBerkasRequest $request, $tahunAjaranId)
    {
        try {
            DB::transaction(function () use ($request, $tahunAjaranId) {
                foreach ($request->urutan as $index => $id) {
                    BerkasTahunAjaran::where('id', $id)
                        ->where('tahun_ajaran_id', $tahunAjaranId)
                        ->update(['urutan' => $index + 1]);
                }
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update urutan: '.$e->getMessage(),
            ], 500);
        }

        return response()->json(['success' => true]);
    }
}
