<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJenisBerkasRequest;
use App\Http\Requests\UpdateJenisBerkasRequest;
use App\Models\JenisBerkas;
use Illuminate\Http\Request;

class JenisBerkasController extends Controller
{
    public function index(Request $request)
    {
        $jenisBerkas = JenisBerkas::when($request->search, fn ($q) => $q
            ->where('nama', 'like', '%'.$request->search.'%')
        )
            ->orderBy('nama')
            ->get();

        return view('admin.jenis-berkas.index', compact('jenisBerkas'));
    }

    public function store(StoreJenisBerkasRequest $request)
    {
        try {
            JenisBerkas::create([
                'nama'             => $request->nama,
                'tipe_file'        => $request->filled('tipe_file') ? $request->tipe_file : 'pdf,jpg,png',
                'ukuran_maksimal'  => $request->filled('ukuran_maksimal') ? $request->ukuran_maksimal : 2048,
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan jenis berkas: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.jenis-berkas.index')
            ->with('success', 'Jenis berkas berhasil ditambahkan.');
    }

    public function update(UpdateJenisBerkasRequest $request, $id)
    {
        $jenisBerkas = JenisBerkas::findOrFail($id);

        try {
            $data = ['nama' => $request->nama];

            // Hanya update kalau dikirim — jangan reset ke default
            if ($request->filled('tipe_file')) {
                $data['tipe_file'] = $request->tipe_file;
            }
            if ($request->filled('ukuran_maksimal')) {
                $data['ukuran_maksimal'] = $request->ukuran_maksimal;
            }

            $jenisBerkas->update($data);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update jenis berkas: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.jenis-berkas.index')
            ->with('success', 'Jenis berkas berhasil diupdate.');
    }

    public function destroy($id)
    {
        $jenisBerkas = JenisBerkas::findOrFail($id);

        if ($jenisBerkas->berkasTahunAjaran()->count() > 0) {
            return back()->with('error', 'Jenis berkas ini tidak dapat dihapus karena sudah digunakan di beberapa tahun ajaran.');
        }

        try {
            $jenisBerkas->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus jenis berkas: '.$e->getMessage());
        }

        return redirect()->route('admin.jenis-berkas.index')
            ->with('success', 'Jenis berkas berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $jenisBerkas = JenisBerkas::onlyTrashed()
            ->when($request->search, fn ($q) => $q
                ->where('nama', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.jenis-berkas.trash', compact('jenisBerkas'));
    }

    public function restore($id)
    {
        $jenisBerkas = JenisBerkas::onlyTrashed()->findOrFail($id);
        $jenisBerkas->restore();

        return back()->with('success', 'Jenis berkas berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $jenisBerkas = JenisBerkas::onlyTrashed()->findOrFail($id);

        // Cegah hapus permanen kalau masih dipakai
        if ($jenisBerkas->berkasTahunAjaran()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus permanen karena masih digunakan di tahun ajaran.');
        }

        try {
            $jenisBerkas->forceDelete();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Jenis berkas berhasil dihapus permanen.');
    }
}