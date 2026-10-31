<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateYayasanRequest;
use App\Models\YayasanInfo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class YayasanController extends Controller
{
    public function index()
    {
        $yayasan = YayasanInfo::first();

        return view('admin.yayasan.index', compact('yayasan'));
    }

    public function update(UpdateYayasanRequest $request)
    {
        $yayasan = YayasanInfo::firstOrCreate([]);

        // Field yang boleh diupdate (explicit, bukan except)
        $data = $request->only([
            'nama_yayasan', 'alamat', 'telepon', 'email',
            'whatsapp', 'facebook', 'instagram', 'twitter',
            'youtube', 'google_maps',
        ]);

        // Simpan path file lama untuk dihapus kalau update gagal
        $oldLogo = $yayasan->logo;
        $oldFavicon = $yayasan->favicon;

        // File baru yang di-upload (untuk rollback kalau gagal)
        $uploadedFiles = [];

        try {
            DB::transaction(function () use (
                $request, $yayasan, &$data,
                &$oldLogo, &$oldFavicon, &$uploadedFiles
            ) {
                // Prioritas 1: upload logo baru (menang atas hapus_logo)
                if ($request->hasFile('logo')) {
                    $data['logo'] = $request->file('logo')->store('yayasan', 'public');
                    $uploadedFiles[] = $data['logo'];
                }
                // Prioritas 2: hapus logo (kalau tidak upload baru)
                elseif ($request->boolean('hapus_logo')) {
                    $data['logo'] = null;
                }

                // Prioritas 1: upload favicon baru
                if ($request->hasFile('favicon')) {
                    $data['favicon'] = $request->file('favicon')->store('yayasan', 'public');
                    $uploadedFiles[] = $data['favicon'];
                }
                // Prioritas 2: hapus favicon
                elseif ($request->boolean('hapus_favicon')) {
                    $data['favicon'] = null;
                }

                $yayasan->update($data);
            });

            // Setelah transaksi sukses, hapus file lama yang diganti/dihapus
            if ($oldLogo && (array_key_exists('logo', $data) && $data['logo'] !== $oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            if ($oldFavicon && (array_key_exists('favicon', $data) && $data['favicon'] !== $oldFavicon)) {
                Storage::disk('public')->delete($oldFavicon);
            }

        } catch (\Exception $e) {
            // Rollback: hapus file baru yang sudah ter-upload
            foreach ($uploadedFiles as $file) {
                Storage::disk('public')->delete($file);
            }

            return back()
                ->with('error', 'Gagal update informasi yayasan: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.yayasan.index')
            ->with('success', 'Informasi yayasan berhasil diperbarui.');
    }
}
