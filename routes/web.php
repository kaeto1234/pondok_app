<?php

use App\Http\Controllers\Admin\BerkasTahunAjaranController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\JadwalMengajarController;
use App\Http\Controllers\Admin\JenisBerkasController;
use App\Http\Controllers\Admin\JenisUjianController;
use App\Http\Controllers\Admin\KitabController;
use App\Http\Controllers\Admin\KurikulumController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PpdbController as AdminPpdbController;
use App\Http\Controllers\Admin\SantriController as AdminSantriController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Admin\TingkatDiniyahController;
use App\Http\Controllers\Admin\YayasanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\AbsensiGuruController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\MateriController;
use App\Http\Controllers\Guru\NilaiController;
use App\Http\Controllers\Guru\SantriController as GuruSantriController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PpdbController;
use App\Http\Controllers\Wali\DashboardController as WaliDashboardController;
use App\Http\Controllers\Wali\SantriController as WaliSantriController;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Support\Facades\Route;

// ─── Public ───────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// PPDB Publik
Route::get('/ppdb', [PpdbController::class, 'index'])->name('ppdb.index');
Route::get('/ppdb/daftar', [PpdbController::class, 'daftar'])->name('ppdb.daftar');
Route::post('/ppdb/store', [PpdbController::class, 'store'])->name('ppdb.store');
Route::get('/ppdb/cek-status', [PpdbController::class, 'cekStatus'])->name('ppdb.cek-status');
Route::post('/ppdb/cek-status', [PpdbController::class, 'hasilCekStatus'])->name('ppdb.hasil-cek-status');
Route::get('/ppdb/selesai/{id}', [PpdbController::class, 'selesai'])->name('ppdb.selesai');

// Halaman kategori & detail post
Route::get('/kategori/{slug}', function ($slug) {
    $category = PostCategory::where('slug', $slug)->firstOrFail();
    $posts = Post::where('post_category_id', $category->id)
        ->where('post_type', 'post')
        ->whereNotNull('published_at')
        ->when(request('search'), fn ($q) => $q->where('title', 'like', '%'.request('search').'%'))
        ->orderBy('published_at', 'desc')
        ->paginate(12)
        ->withQueryString();

    return view('category', compact('category', 'posts'));
})->name('category.list');

Route::get('/page/{slug}', function ($slug) {
    $post = Post::where('slug', $slug)->firstOrFail();
    $category = PostCategory::where('slug', $slug)->first();
    if ($category) {
        $posts = Post::where('post_category_id', $category->id)
            ->where('post_type', 'post')
            ->whereNotNull('published_at')
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        return view('category', compact('category', 'posts'));
    }

    return view('page', compact('post'));
})->name('page.show');

// ─── Admin ────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth.custom', 'role:admin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kategori
    Route::get('/categories', [PostCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/trash', [PostCategoryController::class, 'trash'])->name('categories.trash');
    Route::post('/categories/{id}/restore', [PostCategoryController::class, 'restore'])->name('categories.restore');
    Route::delete('/categories/{id}/force-delete', [PostCategoryController::class, 'forceDelete'])->name('categories.force-delete');
    Route::post('/categories', [PostCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{id}/edit', [PostCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{id}', [PostCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [PostCategoryController::class, 'destroy'])->name('categories.destroy');

    // Post
    Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('/posts/trash', [PostController::class, 'trash'])->name('posts.trash');
    Route::post('/posts/{id}/restore', [PostController::class, 'restore'])->name('posts.restore');
    Route::delete('/posts/{id}/force-delete', [PostController::class, 'forceDelete'])->name('posts.force-delete');
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{id}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{id}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{id}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/posts/upload-image', [PostController::class, 'uploadImage'])->name('posts.upload-image');

    // Pages (halaman statis)
    Route::get('/pages', [PostController::class, 'pages'])->name('posts.pages');

    // Menu Navigasi
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/trash', [MenuController::class, 'trash'])->name('menus.trash');
    Route::post('/menus/{id}/restore', [MenuController::class, 'restore'])->name('menus.restore');
    Route::delete('/menus/{id}/force-delete', [MenuController::class, 'forceDelete'])->name('menus.force-delete');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::put('/menus/{id}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{id}', [MenuController::class, 'destroy'])->name('menus.destroy');

    // Informasi Yayasan
    Route::get('/yayasan', [YayasanController::class, 'index'])->name('yayasan.index');
    Route::put('/yayasan', [YayasanController::class, 'update'])->name('yayasan.update');

    // PPDB
    Route::get('/ppdb', [AdminPpdbController::class, 'index'])->name('ppdb.index');
    Route::get('/ppdb/trash', [AdminPpdbController::class, 'trash'])->name('ppdb.trash');
    Route::post('/ppdb/{id}/restore', [AdminPpdbController::class, 'restore'])->name('ppdb.restore');
    Route::delete('/ppdb/{id}/force-delete', [AdminPpdbController::class, 'forceDelete'])->name('ppdb.force-delete');
    Route::get('/ppdb/{id}', [AdminPpdbController::class, 'show'])->name('ppdb.show');
    Route::post('/ppdb/{id}/verify', [AdminPpdbController::class, 'verify'])->name('ppdb.verify');
    Route::post('/ppdb/{id}/reject', [AdminPpdbController::class, 'reject'])->name('ppdb.reject');
    Route::delete('/ppdb/{id}', [AdminPpdbController::class, 'destroy'])->name('ppdb.destroy');

    // Berkas Tahun Ajaran
    Route::prefix('tahun-ajaran/{tahunAjaranId}/berkas')->name('berkas-tahun-ajaran.')->group(function () {
        Route::get('/', [BerkasTahunAjaranController::class, 'index'])->name('index');
        Route::post('/', [BerkasTahunAjaranController::class, 'store'])->name('store');
        Route::put('/{id}', [BerkasTahunAjaranController::class, 'update'])->name('update');
        Route::delete('/{id}', [BerkasTahunAjaranController::class, 'destroy'])->name('destroy');
        Route::post('/urutan', [BerkasTahunAjaranController::class, 'updateUrutan'])->name('urutan');
    });

    // Tahun Ajaran
    Route::get('/tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
    Route::get('/tahun-ajaran/trash', [TahunAjaranController::class, 'trash'])->name('tahun-ajaran.trash');
    Route::post('/tahun-ajaran/{id}/restore', [TahunAjaranController::class, 'restore'])->name('tahun-ajaran.restore');
    Route::delete('/tahun-ajaran/{id}/force-delete', [TahunAjaranController::class, 'forceDelete'])->name('tahun-ajaran.force-delete');
    Route::post('/tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
    Route::get('/tahun-ajaran/{id}/edit', [TahunAjaranController::class, 'edit'])->name('tahun-ajaran.edit');
    Route::put('/tahun-ajaran/{id}', [TahunAjaranController::class, 'update'])->name('tahun-ajaran.update');
    Route::delete('/tahun-ajaran/{id}', [TahunAjaranController::class, 'destroy'])->name('tahun-ajaran.destroy');
    Route::post('/tahun-ajaran/{id}/set-active', [TahunAjaranController::class, 'setActive'])->name('tahun-ajaran.set-active');

    // Jenis Berkas
    Route::get('/jenis-berkas', [JenisBerkasController::class, 'index'])->name('jenis-berkas.index');
    Route::get('/jenis-berkas/trash', [JenisBerkasController::class, 'trash'])->name('jenis-berkas.trash');
    Route::post('/jenis-berkas/{id}/restore', [JenisBerkasController::class, 'restore'])->name('jenis-berkas.restore');
    Route::delete('/jenis-berkas/{id}/force-delete', [JenisBerkasController::class, 'forceDelete'])->name('jenis-berkas.force-delete');
    Route::post('/jenis-berkas', [JenisBerkasController::class, 'store'])->name('jenis-berkas.store');
    Route::get('/jenis-berkas/{id}/edit', [JenisBerkasController::class, 'edit'])->name('jenis-berkas.edit');
    Route::put('/jenis-berkas/{id}', [JenisBerkasController::class, 'update'])->name('jenis-berkas.update');
    Route::delete('/jenis-berkas/{id}', [JenisBerkasController::class, 'destroy'])->name('jenis-berkas.destroy');

    // Guru
    Route::get('/guru', [GuruController::class, 'index'])->name('guru.index');
    Route::get('/guru/trash', [GuruController::class, 'trash'])->name('guru.trash');
    Route::post('/guru/{id}/restore', [GuruController::class, 'restore'])->name('guru.restore');
    Route::delete('/guru/{id}/force-delete', [GuruController::class, 'forceDelete'])->name('guru.force-delete');
    Route::post('/guru', [GuruController::class, 'store'])->name('guru.store');
    Route::get('/guru/{id}/edit', [GuruController::class, 'edit'])->name('guru.edit');
    Route::put('/guru/{id}', [GuruController::class, 'update'])->name('guru.update');
    Route::delete('/guru/{id}', [GuruController::class, 'destroy'])->name('guru.destroy');

    // Tingkat Diniyah
    Route::get('/tingkat-diniyah', [TingkatDiniyahController::class, 'index'])->name('tingkat-diniyah.index');
    Route::get('/tingkat-diniyah/trash', [TingkatDiniyahController::class, 'trash'])->name('tingkat-diniyah.trash');
    Route::post('/tingkat-diniyah/{id}/restore', [TingkatDiniyahController::class, 'restore'])->name('tingkat-diniyah.restore');
    Route::delete('/tingkat-diniyah/{id}/force-delete', [TingkatDiniyahController::class, 'forceDelete'])->name('tingkat-diniyah.force-delete');
    Route::post('/tingkat-diniyah', [TingkatDiniyahController::class, 'store'])->name('tingkat-diniyah.store');
    Route::put('/tingkat-diniyah/{id}', [TingkatDiniyahController::class, 'update'])->name('tingkat-diniyah.update');
    Route::delete('/tingkat-diniyah/{id}', [TingkatDiniyahController::class, 'destroy'])->name('tingkat-diniyah.destroy');

    // Mata Pelajaran
    Route::get('/mata-pelajaran', [MataPelajaranController::class, 'index'])->name('mata-pelajaran.index');
    Route::get('/mata-pelajaran/trash', [MataPelajaranController::class, 'trash'])->name('mata-pelajaran.trash');
    Route::post('/mata-pelajaran/{id}/restore', [MataPelajaranController::class, 'restore'])->name('mata-pelajaran.restore');
    Route::delete('/mata-pelajaran/{id}/force-delete', [MataPelajaranController::class, 'forceDelete'])->name('mata-pelajaran.force-delete');
    Route::post('/mata-pelajaran', [MataPelajaranController::class, 'store'])->name('mata-pelajaran.store');
    Route::put('/mata-pelajaran/{id}', [MataPelajaranController::class, 'update'])->name('mata-pelajaran.update');
    Route::delete('/mata-pelajaran/{id}', [MataPelajaranController::class, 'destroy'])->name('mata-pelajaran.destroy');

    // Kurikulum
    Route::get('/kurikulum', [KurikulumController::class, 'index'])->name('kurikulum.index');
    Route::get('/kurikulum/trash', [KurikulumController::class, 'trash'])->name('kurikulum.trash');
    Route::post('/kurikulum/{id}/restore', [KurikulumController::class, 'restore'])->name('kurikulum.restore');
    Route::delete('/kurikulum/{id}/force-delete', [KurikulumController::class, 'forceDelete'])->name('kurikulum.force-delete');
    Route::post('/kurikulum', [KurikulumController::class, 'store'])->name('kurikulum.store');
    Route::delete('/kurikulum/{id}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');

    // Jenis Ujian
    Route::get('/jenis-ujian', [JenisUjianController::class, 'index'])->name('jenis-ujian.index');
    Route::get('/jenis-ujian/trash', [JenisUjianController::class, 'trash'])->name('jenis-ujian.trash');
    Route::post('/jenis-ujian/{id}/restore', [JenisUjianController::class, 'restore'])->name('jenis-ujian.restore');
    Route::delete('/jenis-ujian/{id}/force-delete', [JenisUjianController::class, 'forceDelete'])->name('jenis-ujian.force-delete');
    Route::post('/jenis-ujian', [JenisUjianController::class, 'store'])->name('jenis-ujian.store');
    Route::get('/jenis-ujian/{id}/edit', [JenisUjianController::class, 'edit'])->name('jenis-ujian.edit');
    Route::put('/jenis-ujian/{id}', [JenisUjianController::class, 'update'])->name('jenis-ujian.update');
    Route::delete('/jenis-ujian/{id}', [JenisUjianController::class, 'destroy'])->name('jenis-ujian.destroy');

    // Jadwal Mengajar
    Route::get('/jadwal-mengajar', [JadwalMengajarController::class, 'index'])->name('jadwal-mengajar.index');
    Route::get('/jadwal-mengajar/trash', [JadwalMengajarController::class, 'trash'])->name('jadwal-mengajar.trash');
    Route::post('/jadwal-mengajar/{id}/restore', [JadwalMengajarController::class, 'restore'])->name('jadwal-mengajar.restore');
    Route::delete('/jadwal-mengajar/{id}/force-delete', [JadwalMengajarController::class, 'forceDelete'])->name('jadwal-mengajar.force-delete');
    Route::post('/jadwal-mengajar', [JadwalMengajarController::class, 'store'])->name('jadwal-mengajar.store');
    Route::put('/jadwal-mengajar/{id}', [JadwalMengajarController::class, 'update'])->name('jadwal-mengajar.update');
    Route::delete('/jadwal-mengajar/{id}', [JadwalMengajarController::class, 'destroy'])->name('jadwal-mengajar.destroy');

    // Kitab
    Route::get('/kitab', [KitabController::class, 'index'])->name('kitab.index');
    Route::get('/kitab/trash', [KitabController::class, 'trash'])->name('kitab.trash');
    Route::post('/kitab/{id}/restore', [KitabController::class, 'restore'])->name('kitab.restore');
    Route::delete('/kitab/{id}/force-delete', [KitabController::class, 'forceDelete'])->name('kitab.force-delete');
    Route::post('/kitab', [KitabController::class, 'store'])->name('kitab.store');
    Route::get('/kitab/{id}/edit', [KitabController::class, 'edit'])->name('kitab.edit');
    Route::put('/kitab/{id}', [KitabController::class, 'update'])->name('kitab.update');
    Route::delete('/kitab/{id}', [KitabController::class, 'destroy'])->name('kitab.destroy');

    // Santri
    Route::get('/santri', [AdminSantriController::class, 'index'])->name('santri.index');
    Route::get('/santri/trash', [AdminSantriController::class, 'trash'])->name('santri.trash');
    Route::post('/santri/{id}/restore', [AdminSantriController::class, 'restore'])->name('santri.restore');
    Route::delete('/santri/{id}/force-delete', [AdminSantriController::class, 'forceDelete'])->name('santri.force-delete');
    Route::get('/santri/{id}', [AdminSantriController::class, 'show'])->name('santri.show');
    Route::get('/santri/{id}/edit', [AdminSantriController::class, 'edit'])->name('santri.edit');
    Route::put('/santri/{id}', [AdminSantriController::class, 'update'])->name('santri.update');
    Route::delete('/santri/{id}', [AdminSantriController::class, 'destroy'])->name('santri.destroy');
});

// Guru
Route::prefix('guru')->name('guru.')->middleware(['auth.custom', 'role:guru'])->group(function () {

    // Dashboard Guru
    Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
    Route::put('/profile', [GuruDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [GuruDashboardController::class, 'updatePassword'])->name('password.update');

    // Absensi
    Route::get('/absensi', [AbsensiGuruController::class, 'index'])->name('absensi.index');
    Route::get('/absensi/create/{jadwalId}', [AbsensiGuruController::class, 'create'])->name('absensi.create');
    Route::post('/absensi/store/{jadwalId}', [AbsensiGuruController::class, 'store'])->name('absensi.store');
    Route::get('/absensi/rekap', [AbsensiGuruController::class, 'rekap'])->name('absensi.rekap');
    Route::get('/absensi/{absensiGuruId}/edit-santri', [AbsensiGuruController::class, 'editSantri'])->name('absensi.edit-santri');
    Route::put('/absensi/{absensiGuruId}/edit-santri', [AbsensiGuruController::class, 'updateSantri'])->name('absensi.update-santri');

    // Penilaian
    Route::get('/nilai', [NilaiController::class, 'index'])->name('nilai.index');
    Route::get('/nilai/input', [NilaiController::class, 'create'])->name('nilai.create');
    Route::post('/nilai/input', [NilaiController::class, 'store'])->name('nilai.store');
    Route::get('/nilai/rekap', [NilaiController::class, 'rekap'])->name('nilai.rekap');

    // Daftar santri
    Route::get('/santri', [GuruSantriController::class, 'index'])->name('santri.index');
    Route::get('/santri/{id}', [GuruSantriController::class, 'show'])->name('santri.show');

    // Materi
    Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
    Route::post('/materi', [MateriController::class, 'store'])->name('materi.store');
    Route::delete('/materi/{id}', [MateriController::class, 'destroy'])->name('materi.destroy');
});

// Wali
Route::prefix('wali')->name('wali.')->middleware(['auth.custom', 'role:wali'])->group(function () {

    // Dashboard Wali
    Route::get('/dashboard', [WaliDashboardController::class, 'index'])->name('dashboard');
    Route::put('/profile', [WaliDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [WaliDashboardController::class, 'updatePassword'])->name('password.update');

    // penilian,absensi,download materi & nilai
    Route::get('/nilai', [WaliSantriController::class, 'nilai'])->name('santri.nilai');
    Route::get('/nilai/print', [WaliSantriController::class, 'printRapor'])->name('santri.print');
    Route::get('/absensi', [WaliSantriController::class, 'absensi'])->name('santri.absensi');
    Route::get('/materi', [WaliSantriController::class, 'materi'])->name('santri.materi');
    Route::get('/materi/{id}/download', [WaliSantriController::class, 'download'])->name('santri.materi.download');
});

// Route::get('/test-500', function () {
//     abort(500);
// });
