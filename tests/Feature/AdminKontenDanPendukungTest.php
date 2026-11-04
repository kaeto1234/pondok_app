<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\JenisUjian;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\Post;
use App\Models\Role;
use App\Models\Santri;
use App\Models\SantriTingkat;
use App\Models\TahunAjaran;
use App\Models\TingkatDiniyah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminKontenDanPendukungTest extends TestCase
{
    use RefreshDatabase;

    protected function loginAsAdminKonten()
    {
        // Gunakan firstOrCreate agar tidak duplicate ID
        Role::firstOrCreate(['id' => 1], ['name' => 'admin', 'description' => 'Administrator']);

        $admin = User::factory()->create(['role_id' => 1]);

        return $this->withSession([
            'user_id' => $admin->id,
            'user_role' => 'admin',
            'user_name' => $admin->full_name,
        ]);
    }

    // ==========================================
    // TC-037 s/d TC-040: Konten (Artikel/Berita)
    // ==========================================

    public function test_tc_037_tambah_konten_berita()
    {
        $response = $this->loginAsAdminKonten()->post(route('admin.posts.store'), [
            'title' => 'Berita Pondok Terbaru',
            'content' => 'Isi berita lengkap...',
            'post_type' => 'post',
            'published_at' => now()->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect(route('admin.posts.index'));
        $this->assertDatabaseHas('posts', ['title' => 'Berita Pondok Terbaru']);
    }

    public function test_tc_039_ubah_konten_berita()
    {
        Role::firstOrCreate(['id' => 1], ['name' => 'admin', 'description' => 'Administrator']);

        // Bikin user admin khusus buat author_id
        $author = User::factory()->create(['role_id' => 1]);

        $post = Post::create([
            'title' => 'Judul Lama',
            'post_type' => 'post',
            'author_id' => $author->id,
            'slug' => 'judul-lama',
        ]);

        $response = $this->loginAsAdminKonten()->put(route('admin.posts.update', $post->id), [
            'title' => 'Judul Baru',
            'content' => 'Isi baru',
            'post_type' => 'post',
        ]);

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Judul Baru']);
    }

    public function test_tc_040_hapus_konten_berita()
    {
        Role::firstOrCreate(['id' => 1], ['name' => 'admin', 'description' => 'Administrator']);

        $author = User::factory()->create(['role_id' => 1]);

        $post = Post::create([
            'title' => 'Berita Dihapus',
            'post_type' => 'post',
            'author_id' => $author->id,
            'slug' => 'berita-dihapus',
        ]);

        $response = $this->loginAsAdminKonten()->delete(route('admin.posts.destroy', $post->id));

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    // ==========================================
    // TC-045 s/d TC-048: Jenis Ujian
    // ==========================================

    public function test_tc_045_tambah_jenis_ujian()
    {
        $response = $this->loginAsAdminKonten()->post(route('admin.jenis-ujian.store'), [
            'nama' => 'Ujian Tengah Semester',
            'bobot' => 50,
            'keterangan' => 'UTS Ganjil',
        ]);

        $this->assertDatabaseHas('jenis_ujian', ['nama' => 'Ujian Tengah Semester']);
    }

    public function test_tc_047_ubah_jenis_ujian()
    {
        $ujian = JenisUjian::create(['nama' => 'Ujian Lama', 'bobot' => 20]);

        $response = $this->loginAsAdminKonten()->put(route('admin.jenis-ujian.update', $ujian->id), [
            'nama' => 'Ujian Baru',
            'bobot' => 30,
        ]);

        $this->assertDatabaseHas('jenis_ujian', ['id' => $ujian->id, 'nama' => 'Ujian Baru']);
    }

    public function test_tc_048_hapus_jenis_ujian()
    {
        $ujian = JenisUjian::create(['nama' => 'Ujian Dihapus', 'bobot' => 20]);

        $response = $this->loginAsAdminKonten()->delete(route('admin.jenis-ujian.destroy', $ujian->id));

        $this->assertSoftDeleted('jenis_ujian', ['id' => $ujian->id]);
    }

    // ==========================================
    // TC-020: Guru melihat daftar santri
    // ==========================================

    public function test_tc_020_guru_melihat_daftar_santri()
    {
        Role::firstOrCreate(['id' => 1], ['name' => 'admin', 'description' => 'Administrator']);
        Role::firstOrCreate(['id' => 2], ['name' => 'guru', 'description' => 'Guru']);

        $userGuru = User::factory()->create(['role_id' => 2]);
        $guru = Guru::create(['user_id' => $userGuru->id, 'nama_lengkap' => 'Guru Pengajar']);

        $tahun = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $tingkat = TingkatDiniyah::create(['nama_tingkat' => 'Ula 1']);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Fiqih']);
        $kurikulum = Kurikulum::create([
            'tahun_ajaran_id' => $tahun->id,
            'tingkat_diniyah_id' => $tingkat->id,
            'mata_pelajaran_id' => $mapel->id,
            'is_active' => true,
        ]);

        JadwalMengajar::create([
            'tahun_ajaran_id' => $tahun->id,
            'kurikulum_id' => $kurikulum->id,
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'is_active' => true,
        ]);

        $santri = Santri::create([
            'nis' => '112233', 'nama_lengkap' => 'Santri Ajar',
            'jenis_kelamin' => 'L', 'status' => 'aktif',
        ]);
        SantriTingkat::create([
            'santri_id' => $santri->id,
            'tahun_ajaran_id' => $tahun->id,
            'tingkat_id' => $tingkat->id,
            'tanggal_mulai' => now(),
            'status' => 'aktif',
        ]);

        $response = $this->withSession([
            'user_id' => $userGuru->id,
            'user_role' => 'guru',
            'user_name' => $userGuru->full_name,
        ])->get(route('guru.santri.index'));

        $response->assertStatus(200);
        $response->assertSee('Santri Ajar');
    }
}
