# Sistem Informasi Pondok Pesantren Roudlotut Tullab (`pondok_app`)

Aplikasi web sistem informasi akademik, PPDB, dan portal informasi publik untuk Pondok Pesantren Roudlotut Tullab berbasis Laravel 13, Tailwind CSS, dan Vite.

## Fitur Utama

- **Portal Publik & PPDB**: Halaman beranda, profil & artikel (`/page/{slug}`), kategori konten (`/kategori/{slug}`), pendaftaran santri baru (`/ppdb`, `/ppdb/daftar`), dan cek status pendaftaran (`/ppdb/cek-status`).
- **Panel Admin (`/admin`)**: Manajemen data santri, guru, tahun ajaran, tingkat diniyah, mata pelajaran, kurikulum, jadwal mengajar, jenis ujian, verifikasi PPDB, konten/halaman, kategori, menu navigasi, dan informasi yayasan.
- **Panel Guru (`/guru`)**: Dashboard guru, input & rekap absensi guru/santri, input nilai ujian, daftar santri, serta unggah materi pembelajaran.
- **Portal Wali Santri (`/wali`)**: Monitoring nilai dan cetak rapor, rekap absensi santri, serta akses materi pembelajaran.

## Persyaratan Sistem

- PHP >= 8.3
- Composer
- Node.js & NPM
- MySQL 8.0 / MariaDB (atau SQLite untuk pengujian)

## Instalasi

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone <url-repositori>
   cd pondok_app
   ```

2. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) pada file `.env`. Untuk lingkungan produksi, pastikan `APP_DEBUG=false`.

4. **Jalankan migrasi, seeder, dan storage link:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```

## Akun Bawaan (Seeder)

Setelah menjalankan `php artisan db:seed` (atau `migrate --seed`), akun berikut tersedia untuk pengujian:

| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `admin@pondok.com` | `admin123` |
| Guru | `fauzan@pondok.com` | `guru123` |
| Wali Santri | `<username>@wali.pondok.com` | `santri123` |

## Pengujian (Automated Tests)

Jalankan seluruh unit test dan feature test menggunakan Pest / Artisan:

```bash
php artisan test
```
