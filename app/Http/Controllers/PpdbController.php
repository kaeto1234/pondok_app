<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekStatusRequest;
use App\Http\Requests\StorePendaftaranRequest;
use App\Models\BerkasTahunAjaran;
use App\Models\FileBerkasPendaftaran;
use App\Models\Pendaftaran;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PpdbController extends Controller
{
    public function index()
    {
        $tahunAjaranAktif = TahunAjaran::where('is_active', true)->first();

        return view('ppdb.index', compact('tahunAjaranAktif'));
    }

    public function daftar()
    {
        $tahunAjaranAktif = TahunAjaran::where('is_active', true)->first();

        if (! $tahunAjaranAktif) {
            return redirect()->route('ppdb.index')->with('error', 'Maaf, pendaftaran sedang ditutup.');
        }

        $berkasWajib = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->with('jenisBerkas')
            ->orderBy('urutan')
            ->get();

        return view('ppdb.daftar', compact('tahunAjaranAktif', 'berkasWajib'));
    }

    public function store(StorePendaftaranRequest $request)
    {
        $tahunAjaran = TahunAjaran::where('is_active', true)->first();

        if (! $tahunAjaran) {
            return back()->with('error', 'Pendaftaran sedang ditutup.');
        }

        try {
            $pendaftaran = DB::transaction(function () use ($request, $tahunAjaran) {

                // Generate nomor pendaftaran unik
                do {
                    $noPendaftaran = 'REG-'.date('Ymd').'-'.Str::upper(Str::random(6));
                } while (Pendaftaran::where('no_pendaftaran', $noPendaftaran)->exists());

                $pendaftaran = Pendaftaran::create([
                    'no_pendaftaran'      => $noPendaftaran,
                    'tahun_ajaran_id'     => $tahunAjaran->id,
                    'nama_lengkap'        => $request->nama_lengkap,
                    'tempat_lahir'        => $request->tempat_lahir,
                    'tanggal_lahir'       => $request->tanggal_lahir,
                    'jenis_kelamin'       => $request->jenis_kelamin,
                    'asal_sekolah'        => $request->asal_sekolah,
                    'alamat'              => $request->alamat,
                    'nama_orang_tua'      => $request->nama_ayah ?? $request->nama_orang_tua,
                    'nama_ayah'           => $request->nama_ayah,
                    'pekerjaan_ayah'      => $request->pekerjaan_ayah,
                    'nama_ibu'            => $request->nama_ibu,
                    'pekerjaan_ibu'       => $request->pekerjaan_ibu,
                    'telepon_orang_tua'   => $request->telepon_orang_tua,
                    'email'               => $request->email,
                    'tanggal_daftar'      => now(),
                    'status'              => 'pending',
                ]);

                $berkasList = BerkasTahunAjaran::where('tahun_ajaran_id', $tahunAjaran->id)->get();

                foreach ($berkasList as $berkas) {
                    $fieldName = 'berkas_'.$berkas->id;

                    if ($request->hasFile($fieldName)) {
                        $file = $request->file($fieldName);
                        $extension = $file->getClientOriginalExtension();
                        $fileName = Str::uuid().'.'.$extension;

                        $path = $file->storeAs(
                            'ppdb/'.$pendaftaran->id,
                            $fileName,
                            'public'
                        );

                        FileBerkasPendaftaran::create([
                            'pendaftaran_id'          => $pendaftaran->id,
                            'berkas_tahun_ajaran_id'  => $berkas->id,
                            'path_file'               => $path,
                        ]);
                    }
                }

                return $pendaftaran;
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Pendaftaran gagal: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('ppdb.selesai', $pendaftaran->id)
            ->with('success', 'Pendaftaran berhasil! Nomor pendaftaran Anda: '.$pendaftaran->no_pendaftaran);
    }

    public function selesai($id)
    {
        $pendaftaran = Pendaftaran::with('tahunAjaran')->findOrFail($id);

        return view('ppdb.selesai', compact('pendaftaran'));
    }

    public function cekStatus()
    {
        return view('ppdb.cek-status');
    }

    public function hasilCekStatus(CekStatusRequest $request)
    {
        $pendaftaran = Pendaftaran::where('no_pendaftaran', $request->no_pendaftaran)
            ->with('tahunAjaran')
            ->first();

        return view('ppdb.cek-status', compact('pendaftaran'));
    }
}