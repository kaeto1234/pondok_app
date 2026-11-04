<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\JenisUjian;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Role;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\TingkatDiniyah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuruDanWaliAkademikTest extends TestCase
{
    use RefreshDatabase;

    // Helper Setup Data Master
    private function setupMasterData(): array
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $roleGuru = Role::firstOrCreate(['name' => 'guru'], ['description' => 'Guru']);
        $roleWali = Role::firstOrCreate(['name' => 'wali'], ['description' => 'Wali']);

        $tahun = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $tingkat = TingkatDiniyah::create(['nama_tingkat' => 'Ula 1', 'is_active' => true]);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Fiqih', 'is_active' => true]);
        $jenisUjian = JenisUjian::create(['nama' => 'UTS', 'bobot' => 50]);

        $kurikulum = Kurikulum::create([
            'tahun_ajaran_id' => $tahun->id,
            'tingkat_diniyah_id' => $tingkat->id,
            'mata_pelajaran_id' => $mapel->id,
            'is_active' => true,
        ]);

        return compact('tahun', 'tingkat', 'mapel', 'jenisUjian', 'kurikulum', 'roleAdmin', 'roleGuru', 'roleWali');
    }

    private function createUser(int $roleId, string $prefix = 'user'): User
    {
        return User::create([
            'username' => $prefix.'_'.uniqid(),
            'email' => $prefix.'_'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'full_name' => ucfirst($prefix).' Test',
            'is_active' => true,
            'role_id' => $roleId,
        ]);
    }

    // ==========================================
    // TC-018 & TC-019: Guru Nilai & Absensi
    // ==========================================

    public function test_tc_018_guru_mengelola_absensi_santri_valid(): void
    {
        $data = $this->setupMasterData();

        $userGuru = $this->createUser($data['roleGuru']->id, 'guru');
        $guru = Guru::create(['user_id' => $userGuru->id, 'nama_lengkap' => 'Guru Absen']);

        $jadwal = JadwalMengajar::create([
            'tahun_ajaran_id' => $data['tahun']->id,
            'kurikulum_id' => $data['kurikulum']->id,
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'is_active' => true,
        ]);

        // Guru input absensi
        $response = $this->withSession([
            'user_id' => $userGuru->id,
            'user_role' => 'guru',
        ])->post(route('guru.absensi.store', $jadwal->id), [
            'tanggal' => now()->format('Y-m-d'),
            'status' => 'hadir',
            'keterangan' => 'Kelas berjalan lancar',
        ]);

        $response->assertRedirect(route('guru.absensi.index'));
        $this->assertDatabaseHas('absensi_guru', [
            'jadwal_mengajar_id' => $jadwal->id,
            'status' => 'hadir',
        ]);
    }

    public function test_tc_019_memasukkan_nilai_tidak_valid_bva(): void
    {
        $data = $this->setupMasterData();
        $userGuru = $this->createUser($data['roleGuru']->id, 'guru');
        $guru = Guru::create(['user_id' => $userGuru->id, 'nama_lengkap' => 'Guru Nilai']);

        $jadwal = JadwalMengajar::create([
            'tahun_ajaran_id' => $data['tahun']->id,
            'kurikulum_id' => $data['kurikulum']->id,
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'is_active' => true,
        ]);

        // Input nilai 150 (Melebihi batas 100)
        $response = $this->withSession([
            'user_id' => $userGuru->id,
            'user_role' => 'guru',
        ])->post(route('guru.nilai.store'), [
            'jadwal_id' => $jadwal->id,
            'jenis_ujian_id' => $data['jenisUjian']->id,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'nilai' => [
                '1' => 150, // Nilai melampaui batas maksimal
            ],
        ]);

        $response->assertSessionHasErrors(['nilai.1']);
    }

    // ==========================================
    // TC-021 & TC-022: Wali Santri (RBAC)
    // ==========================================

    public function test_tc_021_wali_santri_melihat_nilai_anaknya(): void
    {
        $data = $this->setupMasterData();

        // Buat Wali & Santri
        $userWali = $this->createUser($data['roleWali']->id, 'wali');
        $santri = Santri::create(['nis' => '111', 'nama_lengkap' => 'Anak Wali', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        OrangTua::create(['user_id' => $userWali->id, 'santri_id' => $santri->id, 'nama_ayah' => 'Wali']);

        // Wali buka halaman nilai
        $response = $this->withSession([
            'user_id' => $userWali->id,
            'user_role' => 'wali',
        ])->get(route('wali.santri.nilai'));

        $response->assertStatus(200);
        $response->assertSee('Anak Wali'); // Pastikan nama anak muncul
    }

    public function test_tc_022_wali_santri_a_mencoba_lihat_santri_b_unauthorized(): void
    {
        $data = $this->setupMasterData();

        // Wali A & Santri A
        $userWaliA = $this->createUser($data['roleWali']->id, 'wali_a');
        $santriA = Santri::create(['nis' => '111', 'nama_lengkap' => 'Anak Wali A', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        OrangTua::create(['user_id' => $userWaliA->id, 'santri_id' => $santriA->id, 'nama_ayah' => 'Wali A']);

        // Santri B (Milik orang lain)
        $santriB = Santri::create(['nis' => '222', 'nama_lengkap' => 'Anak Wali B', 'jenis_kelamin' => 'P', 'status' => 'aktif']);

        // 1. Wali A mengakses halaman nilai, data Santri B tidak boleh tampil
        $response = $this->withSession([
            'user_id' => $userWaliA->id,
            'user_role' => 'wali',
        ])->get(route('wali.santri.nilai'));

        $response->assertStatus(200);
        $response->assertSee('Anak Wali A');
        $response->assertDontSee('Anak Wali B');

        // 2. Wali A mencoba akses detail santri via endpoint guru/admin (Manipulasi role / URL)
        $responseUnauthorized = $this->withSession([
            'user_id' => $userWaliA->id,
            'user_role' => 'wali',
        ])->get(route('guru.santri.show', $santriB->id));

        // Harus ditolak 403 Forbidden karena role Wali tidak boleh akses route Guru
        $responseUnauthorized->assertStatus(403);
    }

    // ==========================================
    // TC-049 & TC-050: Guru Upload Materi
    // ==========================================

    public function test_tc_049_guru_menambahkan_materi_pembelajaran(): void
    {
        Storage::fake('public');
        $data = $this->setupMasterData();

        $userGuru = $this->createUser($data['roleGuru']->id, 'guru');
        $guru = Guru::create(['user_id' => $userGuru->id, 'nama_lengkap' => 'Guru Materi']);

        // Jadwal mengajar diperlukan agar validasi StoreMateriRequest lolos
        // (guru hanya boleh upload materi pada mapel dan tingkat yang diajarnya)
        JadwalMengajar::create([
            'tahun_ajaran_id' => $data['tahun']->id,
            'kurikulum_id' => $data['kurikulum']->id,
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'is_active' => true,
        ]);

        $filePdf = UploadedFile::fake()->create('materi_fiqih.pdf', 500, 'application/pdf');

        $response = $this->withSession([
            'user_id' => $userGuru->id,
            'user_role' => 'guru',
        ])->post(route('guru.materi.store'), [
            'judul' => 'Materi Fiqih Bab 1',
            'file' => $filePdf,
            'mapel_id' => $data['mapel']->id,
            'tingkat_id' => $data['tingkat']->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('materi', ['judul' => 'Materi Fiqih Bab 1']);
    }

    public function test_tc_050_guru_upload_materi_format_tidak_valid(): void
    {
        Storage::fake('public');
        $data = $this->setupMasterData();

        $userGuru = $this->createUser($data['roleGuru']->id, 'guru');
        $guru = Guru::create(['user_id' => $userGuru->id, 'nama_lengkap' => 'Guru Materi']);

        JadwalMengajar::create([
            'tahun_ajaran_id' => $data['tahun']->id,
            'kurikulum_id' => $data['kurikulum']->id,
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'is_active' => true,
        ]);

        // Upload file selain pdf/jpg/jpeg/png (misal file .txt)
        $fileTxt = UploadedFile::fake()->create('materi_catatan.txt', 500, 'text/plain');

        $response = $this->withSession([
            'user_id' => $userGuru->id,
            'user_role' => 'guru',
        ])->post(route('guru.materi.store'), [
            'judul' => 'Materi Tidak Valid',
            'file' => $fileTxt,
            'mapel_id' => $data['mapel']->id,
            'tingkat_id' => $data['tingkat']->id,
        ]);

        $response->assertSessionHasErrors(['file']);
        $this->assertDatabaseMissing('materi', ['judul' => 'Materi Tidak Valid']);
    }
}
