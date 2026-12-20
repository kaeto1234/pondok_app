<?php

use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Role;
use App\Models\Santri;
use App\Models\TingkatDiniyah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Helper Login Admin
function loginAsAdminMaster()
{
    $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
    Role::firstOrCreate(['name' => 'guru'], ['description' => 'Guru']);

    $admin = User::factory()->create(['role_id' => $roleAdmin->id]);

    return test()->withSession([
        'user_id' => $admin->id,
        'user_role' => 'admin',
        'user_name' => $admin->full_name,
    ]);
}

// ==========================================
// TC-012 s/d TC-015: Data Guru
// ==========================================

test('TC-012: Menambahkan data guru', function () {
    $response = loginAsAdminMaster()->post(route('admin.guru.store'), [
        'nama_lengkap' => 'Guru Baru',
        'username' => 'gurubaru',
        'email' => 'guru@example.com',
        'password' => 'password123',
        'nip' => '123456789',
    ]);

    $response->assertRedirect(route('admin.guru.index'));
    $this->assertDatabaseHas('guru', ['nama_lengkap' => 'Guru Baru']);
    $this->assertDatabaseHas('users', ['username' => 'gurubaru']);
});

test('TC-014: Mengubah data guru', function () {
    loginAsAdminMaster(); // Bikin role dan admin

    $roleGuru = Role::where('name', 'guru')->first();
    $user = User::factory()->create(['role_id' => $roleGuru->id]);
    $guru = Guru::create(['user_id' => $user->id, 'nama_lengkap' => 'Guru Lama']);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->put(route('admin.guru.update', $guru->id), [
        'nama_lengkap' => 'Guru Diubah',
        'username' => $user->username,
        'email' => $user->email,
        'nip' => '123456789',
    ]);

    $response->assertRedirect(route('admin.guru.index'));
    $this->assertDatabaseHas('guru', ['id' => $guru->id, 'nama_lengkap' => 'Guru Diubah']);
});

test('TC-015: Menghapus data guru', function () {
    loginAsAdminMaster();

    $roleGuru = Role::where('name', 'guru')->first();
    $user = User::factory()->create(['role_id' => $roleGuru->id]);
    $guru = Guru::create(['user_id' => $user->id, 'nama_lengkap' => 'Guru Dihapus']);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->delete(route('admin.guru.destroy', $guru->id));

    $response->assertRedirect(route('admin.guru.index'));
    $this->assertSoftDeleted('guru', ['id' => $guru->id]);
});

// ==========================================
// TC-025 s/d TC-028: Data Santri
// (TC-025 Dihapus karena fitur tambah manual tidak ada)
// ==========================================

test('TC-027: Mengubah data santri', function () {
    loginAsAdminMaster();

    $santri = Santri::create([
        'nis' => '112233', 'nama_lengkap' => 'Santri Lama',
        'jenis_kelamin' => 'L', 'status' => 'aktif',
    ]);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->put(route('admin.santri.update', $santri->id), [
        'nis' => '112233',
        'nama_lengkap' => 'Santri Diubah',
        'jenis_kelamin' => 'L',
        'status' => 'aktif',
    ]);

    $this->assertDatabaseHas('santri', ['id' => $santri->id, 'nama_lengkap' => 'Santri Diubah']);
});

test('TC-028: Menghapus data santri', function () {
    loginAsAdminMaster();

    $santri = Santri::create([
        'nis' => '112233', 'nama_lengkap' => 'Santri Dihapus',
        'jenis_kelamin' => 'L', 'status' => 'lulus',
    ]);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->delete(route('admin.santri.destroy', $santri->id));

    $this->assertSoftDeleted('santri', ['id' => $santri->id]);
});

// ==========================================
// TC-029 s/d TC-032: Tingkat Diniyah
// ==========================================

test('TC-029: Menambahkan program/tingkat diniyah', function () {
    loginAsAdminMaster();

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->post(route('admin.tingkat-diniyah.store'), [
        'nama_tingkat' => 'Ula 1',
        'urutan' => 1,
    ]);

    $this->assertDatabaseHas('tingkat_diniyah', ['nama_tingkat' => 'Ula 1']);
});

test('TC-031: Mengubah program/tingkat diniyah', function () {
    loginAsAdminMaster();

    $tingkat = TingkatDiniyah::create(['nama_tingkat' => 'Ula Lama', 'urutan' => 1]);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->put(route('admin.tingkat-diniyah.update', $tingkat->id), [
        'nama_tingkat' => 'Ula Baru',
        'urutan' => 1,
    ]);

    $this->assertDatabaseHas('tingkat_diniyah', ['id' => $tingkat->id, 'nama_tingkat' => 'Ula Baru']);
});

test('TC-032: Hapus program diniyah', function () {
    loginAsAdminMaster();

    $tingkat = TingkatDiniyah::create(['nama_tingkat' => 'Ula Dihapus', 'urutan' => 1]);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->delete(route('admin.tingkat-diniyah.destroy', $tingkat->id));

    $this->assertSoftDeleted('tingkat_diniyah', ['id' => $tingkat->id]);
});

// ==========================================
// TC-033 s/d TC-036: Mata Pelajaran
// ==========================================

test('TC-033: Tambah mata pelajaran', function () {
    loginAsAdminMaster();

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->post(route('admin.mata-pelajaran.store'), [
        'nama_mapel' => 'Fiqih',
        'deskripsi' => 'Pelajaran Fiqih Dasar',
    ]);

    $this->assertDatabaseHas('mata_pelajaran', ['nama_mapel' => 'Fiqih']);
});

test('TC-035: Ubah mata pelajaran', function () {
    loginAsAdminMaster();

    $mapel = MataPelajaran::create(['nama_mapel' => 'Mapel Lama']);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->put(route('admin.mata-pelajaran.update', $mapel->id), [
        'nama_mapel' => 'Mapel Baru',
    ]);

    $this->assertDatabaseHas('mata_pelajaran', ['id' => $mapel->id, 'nama_mapel' => 'Mapel Baru']);
});

test('TC-036: Hapus mata pelajaran', function () {
    loginAsAdminMaster();

    $mapel = MataPelajaran::create(['nama_mapel' => 'Mapel Dihapus']);

    $response = test()->withSession([
        'user_id' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()->id,
        'user_role' => 'admin',
    ])->delete(route('admin.mata-pelajaran.destroy', $mapel->id));

    $this->assertSoftDeleted('mata_pelajaran', ['id' => $mapel->id]);
});
