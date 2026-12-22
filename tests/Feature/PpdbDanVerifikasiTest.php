<?php

namespace Tests\Feature;

use App\Models\BerkasTahunAjaran;
use App\Models\JenisBerkas;
use App\Models\Pendaftaran;
use App\Models\Role;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PpdbDanVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function loginAsAdminPpdb()
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        Role::firstOrCreate(['name' => 'guru'], ['description' => 'Guru']);
        Role::firstOrCreate(['name' => 'wali'], ['description' => 'Wali Santri']);

        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);

        return $this->withSession([
            'user_id' => $admin->id,
            'user_role' => 'admin',
            'user_name' => $admin->full_name,
        ]);
    }

    public function test_tc_004_formulir_ppdb_tidak_lengkap()
    {
        TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);

        $response = $this->post(route('ppdb.store'), [
            'nama_lengkap' => '',
            'email' => '',
        ]);

        $response->assertSessionHasErrors(['nama_lengkap', 'email']);
    }

    public function test_tc_005_berkas_ppdb_tidak_sesuai_ketentuan()
    {
        $tahunAjaran = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);

        $jenisBerkas = JenisBerkas::create([
            'nama' => 'Kartu Keluarga',
            'tipe_file' => 'pdf,jpg',
            'ukuran_maksimal' => 2048,
        ]);

        $berkasTA = BerkasTahunAjaran::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jenis_berkas_id' => $jenisBerkas->id,
            'is_wajib' => true,
            'urutan' => 1,
        ]);

        $fileSalah = UploadedFile::fake()->create('video.mp4', 15000);

        $response = $this->post(route('ppdb.store'), [
            'nama_lengkap' => 'Calon Santri',
            'jenis_kelamin' => 'L',
            'email' => 'calon@example.com',
            'berkas_'.$berkasTA->id => $fileSalah,
        ]);

        $response->assertSessionHasErrors(['berkas_'.$berkasTA->id]);
    }

    public function test_tc_016_menerima_pendaftaran_ppdb()
    {
        $tahunAjaran = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-999',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_lengkap' => 'Santri Diterima',
            'jenis_kelamin' => 'L',
            'email' => 'diterima@example.com',
            'status' => 'pending',
        ]);

        Mail::fake();

        $response = $this->loginAsAdminPpdb()->post(route('admin.ppdb.verify', $pendaftaran->id), [
            'catatan' => 'Berkas lengkap.',
        ]);

        // Tetap pakai ini untuk jaga-jaga kalau masih ada error lain
        if (session('error')) {
            dump('SISTEM GAGAL:', session('error'));
        }

        $response->assertRedirect(route('admin.ppdb.index'));

        $this->assertDatabaseHas('pendaftaran', [
            'id' => $pendaftaran->id,
            'status' => 'diverifikasi',
        ]);

        $roleWali = Role::where('name', 'wali')->first();

        $this->assertDatabaseHas('users', [
            'email' => 'diterima@example.com',
            'role_id' => $roleWali->id,
        ]);

        $this->assertDatabaseHas('santri', [
            'pendaftaran_id' => $pendaftaran->id,
            'nama_lengkap' => 'Santri Diterima',
        ]);
    }

    public function test_tc_017_menolak_pendaftaran_ppdb()
    {
        $tahunAjaran = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-888',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_lengkap' => 'Santri Ditolak',
            'jenis_kelamin' => 'P',
            'email' => 'ditolak@example.com',
            'status' => 'pending',
        ]);

        $response = $this->loginAsAdminPpdb()->post(route('admin.ppdb.reject', $pendaftaran->id), [
            'catatan' => 'Berkas tidak jelas dan tidak sesuai.',
        ]);

        $response->assertRedirect(route('admin.ppdb.index'));

        $this->assertDatabaseHas('pendaftaran', [
            'id' => $pendaftaran->id,
            'status' => 'ditolak',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'ditolak@example.com',
        ]);
    }
}
