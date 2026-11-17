# RecycleMate

RecycleMate adalah platform pengelolaan sampah berbasis web yang membantu warga memilah, mencatat, dan menyetorkan sampah daur ulang ke mitra bank sampah, lalu mengumpulkan poin dari berat aktual yang diverifikasi mitra.

Dokumen produk: [`prd.md`](prd.md) (jika tersedia di root proyek).

## Stack

- PHP 8.3 + Laravel 13
- MySQL 8 (InnoDB)
- Blade + Tailwind CSS 4 + Alpine.js
- Laravel Breeze (autentikasi)
- Vite
- PHPUnit

## Status implementasi

Fondasi (Fase 0–2) dan modul katalog & pencatatan sampah (Fase 3–4) sudah tersedia:

- Setup proyek, Tailwind CSS 4, dan MySQL
- Skema database lengkap: kategori sampah, catatan sampah, mitra, setoran, item setoran, buku mutasi poin, reward, redemption, activity log, notifikasi
- Model, relasi, factory, seeder, dan policy
- Autentikasi: registrasi (email + nomor HP), login/logout, reset password, profil
- Otorisasi berbasis peran: `user`, `partner`, `admin`
- Dashboard untuk warga, mitra, dan admin
- Katalog & panduan pemilahan publik: daftar kategori, pencarian, contoh barang, cara memilah, dan cara membersihkan (`/panduan`)
- Direktori mitra bank sampah publik: lokasi, jam operasional, dan kategori yang diterima (`/mitra`)
- Pencatatan sampah warga: CRUD catatan, unggah foto, dan estimasi poin otomatis berdasarkan tarif kategori (`/sampah-saya`)

Fitur berikutnya: pengajuan setoran, verifikasi mitra + poin otomatis, riwayat & dampak, panel admin lengkap.

## Setup lokal

1. Pastikan MySQL berjalan (mis. melalui Laragon), lalu buat database:

   ```sh
   mysql -u root -e "CREATE DATABASE recyclemate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

2. Salin konfigurasi lingkungan dan sesuaikan kredensial database:

   ```sh
   copy .env.example .env
   php artisan key:generate
   ```

3. Pasang dependensi, migrasi, dan seed:

   ```sh
   composer install
   npm install
   php artisan migrate:fresh --seed
   php artisan storage:link
   npm run build
   ```

4. Jalankan aplikasi:

   ```sh
   composer run dev
   ```

   Aplikasi tersedia di <http://localhost:8000>.

## Akun demo

Semua akun memakai password `password`.

| Peran | Email | Halaman awal |
|---|---|---|
| Admin | `pele@test` | `/admin` |
| Mitra | `mitra@recyclemate.test` | `/partner` |
| Warga | `warga@recyclemate.test` | `/dashboard` |

Data seed mencakup 8 kategori sampah (6 kategori berpoin), satu mitra bank sampah, dan tiga reward contoh.

## Pengujian

```sh
php artisan test
```

Tes berjalan pada SQLite in-memory sesuai `phpunit.xml`, sementara aplikasi lokal memakai MySQL.

## Struktur penting

- `app/Enums` — `UserRole`, `DepositStatus`, `DepositMethod`, `WasteItemStatus`, `LedgerType`, `RedemptionStatus`
- `app/Models` — model domain beserta relasi dan scope
- `app/Policies` — otorisasi per peran dan kepemilikan data
- `app/Http/Middleware/EnsureUserHasRole.php` — middleware alias `role`
- `database/migrations` — skema lengkap
- `database/seeders` — kategori, akun demo, mitra, reward
- `resources/views/layouts` — layout publik, autentikasi, dan area aplikasi
- `resources/views/components/ui` — komponen antarmuka (tombol, kartu, badge, alert, dll.)
