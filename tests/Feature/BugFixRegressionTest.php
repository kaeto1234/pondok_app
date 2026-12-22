<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Role;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\TingkatDiniyah;
use App\Models\User;
use App\Models\YayasanInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BugFixRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_bug01_guru_absensi_rekap_returns_200(): void
    {
        $roleGuru = Role::firstOrCreate(['name' => 'guru'], ['description' => 'Guru']);
        $userGuru = User::factory()->create(['role_id' => $roleGuru->id]);
        Guru::create(['user_id' => $userGuru->id, 'nama_lengkap' => 'Ustadz Fauzan']);

        $response = $this->withSession([
            'user_id' => $userGuru->id,
            'user_role' => 'guru',
            'user_name' => $userGuru->full_name,
        ])->get(route('guru.absensi.rekap'));

        $response->assertStatus(200);
    }

    public function test_bug02_admin_santri_edit_view_renders_and_updates(): void
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);

        TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $tingkat = TingkatDiniyah::create(['nama_tingkat' => 'Ula 1', 'urutan' => 1, 'is_active' => true]);

        $santri = Santri::create([
            'nis' => '2026001',
            'nama_lengkap' => 'Ahmad Santri',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $session = [
            'user_id' => $admin->id,
            'user_role' => 'admin',
            'user_name' => $admin->full_name,
        ];

        $response = $this->withSession($session)->get(route('admin.santri.edit', $santri->id));
        $response->assertStatus(200);
        $response->assertSee('Ahmad Santri');
        $response->assertSee($tingkat->nama_tingkat);

        $updateResponse = $this->withSession($session)->put(route('admin.santri.update', $santri->id), [
            'nis' => '2026001',
            'nama_lengkap' => 'Ahmad Santri Updated',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'tingkat_id' => $tingkat->id,
        ]);

        $updateResponse->assertRedirect(route('admin.santri.show', $santri->id));
        $this->assertDatabaseHas('santri', [
            'id' => $santri->id,
            'nama_lengkap' => 'Ahmad Santri Updated',
        ]);
    }

    public function test_bug04_homepage_uses_valid_route_prefixes_and_footer_logo_path(): void
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $author = User::factory()->create(['role_id' => $roleAdmin->id]);

        $catProgram = PostCategory::create(['name' => 'Program Unggulan', 'slug' => 'program-unggulan']);
        $catFasilitas = PostCategory::create(['name' => 'Fasilitas', 'slug' => 'fasilitas']);
        $catBerita = PostCategory::create(['name' => 'Berita', 'slug' => 'berita']);

        Post::create([
            'title' => 'Tahfidz Al-Quran',
            'slug' => 'tahfidz',
            'content' => 'Program tahfidz',
            'post_type' => 'post',
            'post_category_id' => $catProgram->id,
            'author_id' => $author->id,
            'published_at' => now(),
        ]);

        Post::create([
            'title' => 'Masjid Pondok',
            'slug' => 'masjid-pondok',
            'content' => 'Fasilitas masjid',
            'post_type' => 'post',
            'post_category_id' => $catFasilitas->id,
            'author_id' => $author->id,
            'published_at' => now(),
        ]);

        Post::create([
            'title' => 'Santri Raih Juara 1',
            'slug' => 'santri-raih-juara-1',
            'content' => 'Berita prestasi',
            'post_type' => 'post',
            'post_category_id' => $catBerita->id,
            'author_id' => $author->id,
            'published_at' => now(),
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee(route('page.show', 'tahfidz'), false);
        $response->assertSee(route('page.show', 'santri-raih-juara-1'), false);
        $response->assertSee(route('category.list', 'fasilitas'), false);
        $response->assertSee(route('category.list', 'berita'), false);
        $response->assertSee('assets/logo_ponpes.png', false);
        $response->assertDontSee('asset/logo_ponpes.png', false);
    }

    public function test_bug05_admin_yayasan_textarea_does_not_double_escape_google_maps(): void
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);

        YayasanInfo::create([
            'nama_yayasan' => 'Ponpes Roudlotut Tullab',
            'google_maps' => '&lt;iframe src=&quot;https://www.google.com/maps/embed?pb=123&quot;&gt;&lt;/iframe&gt;',
        ]);

        $response = $this->withSession([
            'user_id' => $admin->id,
            'user_role' => 'admin',
            'user_name' => $admin->full_name,
        ])->get(route('admin.yayasan.index'));

        $response->assertStatus(200);
        $response->assertDontSee('&amp;lt;iframe', false);
        $response->assertSee('&lt;iframe src=&quot;https://www.google.com/maps/embed?pb=123&quot;&gt;&lt;/iframe&gt;</textarea>', false);
    }
}

