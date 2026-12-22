<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectPpdbRequest;
use App\Http\Requests\VerifyPpdbRequest;
use App\Mail\AkunSantriCreated;
use App\Models\OrangTua;
use App\Models\Pendaftaran;
use App\Models\Role;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PpdbController extends Controller
{
    private function currentAdminUserId(): ?int
    {
        $sessionUserId = session('user_id');

        if (! empty($sessionUserId)) {
            return (int) $sessionUserId;
        }

        return auth()->id() ? (int) auth()->id() : null;
    }

    public function index(Request $request)
    {
        $pendaftarans = Pendaftaran::with('tahunAjaran')
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_lengkap', 'like', '\%'.$request->search.'%')
                        ->orWhere('no_pendaftaran', 'like', '%'.$request->search.'%')
                        ->orWhere('email', 'like', '%'.$request->search.'%');
                })
            )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.ppdb.index', compact('pendaftarans'));
    }

    public function show($id)
    {
        $pendaftaran = Pendaftaran::with(['tahunAjaran', 'fileBerkas.berkasTahunAjaran.jenisBerkas'])->findOrFail($id);

        return view('admin.ppdb.show', compact('pendaftaran'));
    }

    public function verify(VerifyPpdbRequest $request, $id)
    {
        $pendaftaran = Pendaftaran::findOrFail($id);
        $verifierId = $this->currentAdminUserId();

        try {
            $result = DB::transaction(function () use ($pendaftaran, $request, $verifierId) {
                $waliRoleId = Role::where('name', 'wali')->value('id');

                if (! $waliRoleId) {
                    throw new \RuntimeException("Role 'wali' tidak ditemukan di database.");
                }

                // 1. Update status pendaftaran
                $pendaftaran->update([
                    'status' => 'diverifikasi',
                    'diverifikasi_oleh' => $verifierId,
                    'diverifikasi_pada' => now(),
                    'catatan' => $request->catatan,
                ]);

                // 2. Generate NIS unik
                $nis = null;
                $attempts = 0;
                do {
                    $candidate = date('Y').str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    if (! Santri::where('nis', $candidate)->exists()) {
                        $nis = $candidate;
                    }
                    $attempts++;
                } while (! $nis && $attempts < 100);

                if (! $nis) {
                    throw new \Exception('Gagal generate NIS unik. Coba lagi.');
                }

                // 3. Buat data Santri
                $santri = Santri::create([
                    'nis' => $nis,
                    'pendaftaran_id' => $pendaftaran->id,
                    'nama_lengkap' => $pendaftaran->nama_lengkap,
                    'tempat_lahir' => $pendaftaran->tempat_lahir,
                    'tanggal_lahir' => $pendaftaran->tanggal_lahir,
                    'jenis_kelamin' => $pendaftaran->jenis_kelamin,
                    'alamat' => $pendaftaran->alamat,
                    'telepon' => $pendaftaran->telepon_orang_tua,
                    'status' => 'aktif',
                ]);

                // 4. Generate password random
                $passwordPlain = Str::random(8);

                // 5. Buat akun User untuk wali santri
                $user = User::create([
                    'username' => $pendaftaran->email,
                    'email' => $pendaftaran->email,
                    'password' => Hash::make($passwordPlain),
                    'full_name' => $pendaftaran->nama_ayah ?? $pendaftaran->nama_orang_tua ?? $pendaftaran->nama_lengkap,
                    'is_active' => true,
                    'role_id' => $waliRoleId,
                ]);

                // 6. Buat data OrangTua
                OrangTua::create([
                    'santri_id' => $santri->id,
                    'user_id' => $user->id,
                    'nama_ayah' => $pendaftaran->nama_ayah,
                    'pekerjaan_ayah' => $pendaftaran->pekerjaan_ayah,
                    'nama_ibu' => $pendaftaran->nama_ibu,
                    'pekerjaan_ibu' => $pendaftaran->pekerjaan_ibu,
                    'telepon_ayah' => $pendaftaran->telepon_orang_tua,
                    'alamat' => $pendaftaran->alamat,
                ]);

                return [
                    'santri' => $santri,
                    'user' => $user,
                    'password' => $passwordPlain,
                ];
            });

            // 7. Kirim email DI LUAR transaksi
            try {
                Mail::to($result['user']->email)->send(
                    new AkunSantriCreated($result['santri'], $result['user'], $result['password'])
                );
            } catch (\Exception $e) {
                Log::error('Gagal kirim email PPDB: '.$e->getMessage());
            }

        } catch (\Exception $e) {
            Log::error('Gagal verifikasi PPDB: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }

        return redirect()->route('admin.ppdb.index')
            ->with('success', 'Pendaftaran berhasil diverifikasi. Akun wali santri telah dibuat dan email notifikasi telah dikirim.');
    }

    public function reject(RejectPpdbRequest $request, $id)
    {
        $pendaftaran = Pendaftaran::findOrFail($id);

        try {
            $pendaftaran->update([
                'status' => 'ditolak',
                'diverifikasi_oleh' => $this->currentAdminUserId(),
                'diverifikasi_pada' => now(),
                'catatan' => $request->catatan,
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal reject PPDB: '.$e->getMessage());

            return back()->with('error', 'Gagal menolak pendaftaran: '.$e->getMessage());
        }

        return redirect()->route('admin.ppdb.index')
            ->with('success', 'Pendaftaran telah ditolak.');
    }

    /**
     * Hapus pendaftaran (soft delete)
     */
    public function destroy($id)
    {
        $pendaftaran = Pendaftaran::findOrFail($id);

        if ($pendaftaran->status === 'diverifikasi') {
            return back()->with('error', 'Tidak bisa menghapus pendaftaran yang sudah diverifikasi (sudah menjadi santri).');
        }

        $pendaftaran->delete();

        return redirect()->route('admin.ppdb.index')
            ->with('success', 'Pendaftaran berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    /**
     * Tampilkan data pendaftaran yang terhapus
     */
    public function trash(Request $request)
    {
        $pendaftarans = Pendaftaran::onlyTrashed()
            ->with('tahunAjaran')
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_lengkap', 'like', '\%'.$request->search.'%')
                        ->orWhere('no_pendaftaran', 'like', '%'.$request->search.'%')
                        ->orWhere('email', 'like', '%'.$request->search.'%');
                })
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.ppdb.trash', compact('pendaftarans'));
    }

    /**
     * Pulihkan data pendaftaran
     */
    public function restore($id)
    {
        $pendaftaran = Pendaftaran::onlyTrashed()->findOrFail($id);
        $pendaftaran->restore();

        return back()->with('success', 'Pendaftaran berhasil dipulihkan.');
    }

    /**
     * Hapus permanen pendaftaran + file berkas
     */
    public function forceDelete($id)
    {
        $pendaftaran = Pendaftaran::onlyTrashed()->findOrFail($id);

        try {
            DB::transaction(function () use ($pendaftaran) {
                foreach ($pendaftaran->fileBerkas as $file) {
                    if ($file->path_file) {
                        Storage::disk('public')->delete($file->path_file);
                    }
                    $file->delete();
                }

                $folderPath = 'ppdb/'.$pendaftaran->id;
                if (Storage::disk('public')->exists($folderPath)) {
                    Storage::disk('public')->deleteDirectory($folderPath);
                }

                $pendaftaran->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Pendaftaran berhasil dihapus permanen.');
    }
}
