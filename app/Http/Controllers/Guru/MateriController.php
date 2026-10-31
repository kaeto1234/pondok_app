<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMateriRequest;
use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\Materi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MateriController extends Controller
{
    public function index()
    {
        $guru = Guru::where('user_id', session('user_id'))->firstOrFail();

        $materi = Materi::with(['mataPelajaran', 'tingkat'])
            ->where('diupload_oleh', session('user_id'))
            ->latest()
            ->paginate(15);

        $jadwal = JadwalMengajar::with(['kurikulum.mataPelajaran', 'kurikulum.tingkatDiniyah'])
            ->where('guru_id', $guru->id)
            ->where('is_active', true)
            ->get();

        $mapelList = $jadwal->map(fn ($j) => $j->kurikulum->mataPelajaran)->unique('id');
        $tingkatList = $jadwal->map(fn ($j) => $j->kurikulum->tingkatDiniyah)->unique('id');

        return view('guru.materi.index', compact('materi', 'mapelList', 'tingkatList'));
    }

    public function store(StoreMateriRequest $request)
    {
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $fileName = Str::uuid().'.'.$extension;
        $path = null;

        try {
            DB::transaction(function () use ($request, $file, $fileName, &$path) {
                $path = $file->storeAs('materi', $fileName, 'public');

                Materi::create([
                    'judul' => $request->judul,
                    'deskripsi' => $request->deskripsi,
                    'path_file' => $path,
                    'ukuran_file' => $file->getSize(),
                    'mapel_id' => $request->mapel_id,
                    'tingkat_id' => $request->tingkat_id,
                    'diupload_oleh' => session('user_id'),
                    'diunduh' => 0,
                ]);
            });
        } catch (\Exception $e) {
            // Rollback: hapus file kalau sudah ter-upload
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            return back()
                ->with('error', 'Gagal mengupload materi: '.$e->getMessage())
                ->withInput();
        }

        return back()->with('success', 'Materi berhasil diupload.');
    }

    public function destroy($id)
    {
        $materi = Materi::where('diupload_oleh', session('user_id'))->findOrFail($id);

        $pathToDelete = $materi->path_file;

        try {
            // Hapus DB dulu, baru file
            DB::transaction(function () use ($materi) {
                $materi->delete();
            });

            // Setelah DB sukses, hapus file
            if ($pathToDelete) {
                Storage::disk('public')->delete($pathToDelete);
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus materi: '.$e->getMessage());
        }

        return back()->with('success', 'Materi berhasil dihapus.');
    }
}
