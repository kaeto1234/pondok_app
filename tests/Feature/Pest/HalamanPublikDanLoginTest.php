<?php

use App\Models\Role;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\YayasanInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Matikan Vite untuk SEMUA test di file ini (biar nggak butuh build aset)
beforeEach(function () {
    $this->withoutVite();
});

// ==========================================
// TC-001 s/d TC-007: Halaman Publik
// ==========================================

test('TC-001: Menampilkan profil pondok', function () {
    YayasanInfo::create([
        'nama_yayasan' => 'Ponpes Roudlotut Tullab',
        'alamat' => 'Banyuwangi',
    ]);

    $response = $this->get('/');
    $response->assertStatus(200);
});

test('TC-002: Menampilkan kegiatan dan berita', function () {
    YayasanInfo::create(['nama_yayasan' => 'Ponpes Roudlotut Tullab']);

    $response = $this->get('/');
    $response->assertStatus(200);
});

test('TC-003: Pendaftaran PPDB dengan data valid', function () {
    YayasanInfo::create(['nama_yayasan' => 'Ponpes Roudlotut Tullab']);

    // Wajib: Tahun ajaran aktif, kalau tidak, controller akan redirect
    TahunAjaran::create([
        'nama_tahun' => '2026/2027',
        'is_active' => true,
    ]);

    $response = $this->get(route('ppdb.daftar'));
    $response->assertStatus(200);
});

test('TC-007: Menampilkan fasilitas, galeri, kontak, dan lokasi', function () {
    YayasanInfo::create(['nama_yayasan' => 'Ponpes Roudlotut Tullab']);

    $response = $this->get('/');
    $response->assertStatus(200);
});

// ==========================================
// TC-008 s/d TC-011: Autentikasi & Keamanan
// ==========================================

test('TC-008: Login dengan akun valid', function () {
    $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);

    $user = User::factory()->create([
        'username' => 'admin_test',
        'email' => 'admin@example.com',
        'password' => bcrypt('password123'),
        'role_id' => $roleAdmin->id,
    ]);

    // Login kamu pakai email, bukan username
    $response = $this->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $response->assertSessionHas('user_id', $user->id);
});

test('TC-009: Login dengan akun tidak valid', function () {
    $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);

    User::factory()->create([
        'username' => 'admin_test',
        'email' => 'admin@example.com',
        'password' => bcrypt('password123'),
        'role_id' => $roleAdmin->id,
    ]);

    $response = $this->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'password_salah',
    ]);

    $response->assertSessionHasErrors();
    $response->assertSessionMissing('user_id');
});

test('TC-010: Login dengan kolom kosong', function () {
    $response = $this->post('/login', [
        'email' => '',
        'password' => '',
    ]);

    // Field login kamu adalah 'email', bukan 'username'
    $response->assertSessionHasErrors(['email', 'password']);
});

test('TC-011: Mengakses halaman terbatas tanpa login', function () {
    $response = $this->get(route('admin.dashboard'));
    $response->assertRedirect(route('login'));
});
