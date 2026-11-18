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

Fondasi (Fase 0–2) serta modul katalog, pencatatan sampah, dan setoran (Fase 3–5) sudah tersedia:

- Setup proyek, Tailwind CSS 4, dan MySQL
- Skema database lengkap: kategori sampah, catatan sampah, mitra, setoran, item setoran, buku mutasi poin, reward, redemption, activity log, notifikasi
- Model, relasi, factory, seeder, dan policy
- Autentikasi: registrasi (email + nomor HP), login/logout, reset password, profil
- Otorisasi berbasis peran: `user`, `partner`, `admin`
- Dashboard untuk warga, mitra, dan admin
- Katalog & panduan pemilahan publik: daftar kategori, pencarian, contoh barang, cara memilah, dan cara membersihkan (`/panduan`)
- Direktori mitra bank sampah publik: lokasi, jam operasional, dan kategori yang diterima (`/mitra`)
- Pencatatan sampah warga: CRUD catatan, unggah foto, dan estimasi poin otomatis berdasarkan tarif kategori (`/sampah-saya`)
- Pengajuan setoran warga: pilih draf catatan (digabung per kategori), mitra, metode antar sendiri/dijemput, dan jadwal (`/setoran`)
- Pembatalan setoran oleh warga selama belum diverifikasi; catatan sampah otomatis kembali menjadi draf
- Verifikasi mitra: konfirmasi setoran, penjemputan, penolakan dengan alasan, serta input berat aktual per kategori (`/partner/setoran`)
- Rekap sampah mitra: ringkasan berat aktual, poin, kategori, tren 6 bulan, dan daftar setoran terverifikasi dengan filter periode (`/partner/rekap`)
- Poin otomatis dari berat aktual × tarif yang dikunci saat pengajuan, dicatat di buku mutasi poin append-only dan ditambahkan ke saldo warga
- Riwayat & dampak warga: ringkasan berat tersetor, poin, estimasi CO₂e, kontribusi per kategori, riwayat setoran dengan filter status, serta buku mutasi poin (`/riwayat`, `/riwayat/poin`)
- Penukaran reward warga: katalog reward, pemotongan poin otomatis, reservasi stok, pembatalan dengan pengembalian poin, dan riwayat penukaran (`/reward`, `/reward/penukaran`)
- Notifikasi dalam aplikasi: lonceng notifikasi di header, halaman notifikasi, dan tanda sudah dibaca untuk pembaruan setoran serta penukaran reward (`/notifikasi`)
- Panel admin: kelola kategori & poin, mitra bank sampah, pengguna & peran, reward, antrean penukaran reward (penuhi/batalkan), serta log aktivitas baca-saja (`/admin`)

Seluruh modul PRD (Fase 0–6) sudah tersedia.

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

## Checklist produksi

Seeder demo (akun contoh, mitra contoh, reward contoh, dan setoran dummy) hanya berjalan saat `APP_ENV` bukan `production`. Di produksi `DatabaseSeeder` hanya mengisi katalog kategori sampah.

1. Siapkan `.env` produksi:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`
   - `APP_KEY` baru melalui `php artisan key:generate`
   - kredensial MySQL khusus aplikasi (bukan `root` tanpa password)
   - `SESSION_SECURE_COOKIE=true` dan `SESSION_ENCRYPT=true`
   - konfigurasi `MAIL_*` bila email transaksional dibutuhkan
2. Aktifkan HTTPS. Header HSTS hanya dikirim untuk request HTTPS.
3. Bangun dan siapkan aplikasi:

   ```sh
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

4. Buat akun admin pertama:

   ```sh
   php artisan recyclemate:create-admin
   ```

   Bisa juga tanpa interaksi:

   ```sh
   php artisan recyclemate:create-admin --name="Admin" --email="admin@domain-anda" --password="kata-sandi-kuat"
   ```

5. Jangan menjalankan `migrate:fresh` atau seed data demo di produksi.

### Catatan keamanan

- Verifikasi email belum diwajibkan karena aplikasi tidak bergantung pada email transaksional. Aktifkan `MustVerifyEmail` bila alur email dibutuhkan.
- Content Security Policy belum diterapkan karena UI memakai Alpine.js dan beberapa skrip inline. Tambahkan CSP berbasis nonce setelah skrip inline dihapus.
- Registrasi, reset password, dan konfirmasi password dibatasi 6 percobaan per menit per IP.

## Akun demo

Hanya tersedia pada lingkungan non-produksi (`APP_ENV` lokal atau testing). Semua akun memakai password `password`.

| Peran | Email | Halaman awal |
|---|---|---|
| Admin | `pele@test` | `/admin` |
| Mitra | `mitra@recyclemate.test` | `/partner` |
| Warga | `warga@recyclemate.test` | `/dashboard` |

Data seed mencakup 8 kategori sampah (6 kategori berpoin), satu mitra bank sampah, tiga reward contoh, dan satu setoran selesai untuk warga demo (520 poin) agar katalog reward dan halaman dampak bisa langsung dicoba. Sepuluh setoran dummy (durasi verifikasi 3–78 jam) juga disiapkan agar grafik perbandingan berat dan box plot durasi di dashboard admin langsung terisi.

Alur demo setoran: masuk sebagai warga, catat sampah di `/sampah-saya`, ajukan di `/setoran`, lalu masuk sebagai mitra untuk konfirmasi dan verifikasi di `/partner/setoran`. Saldo poin warga langsung bertambah setelah verifikasi. Ringkasan dampak dan buku mutasi poin tersedia di `/riwayat` dan `/riwayat/poin`.

Alur demo reward: sebagai warga, buka `/reward` untuk menukar poin (stok berkurang dan poin terpotong). Penukaran bisa dibatalkan selama masih menunggu di `/reward/penukaran`. Masuk sebagai admin untuk memproses antrean di `/admin/penukaran`; warga menerima notifikasi di lonceng header atau `/notifikasi`.

Alur demo admin: masuk sebagai admin, buka `/admin` untuk melihat ringkasan platform. Dari sana kelola kategori & tarif poin, daftarkan lokasi mitra beserta kategori yang diterima, buat akun dan ubah peran, atur katalog reward, serta telusuri log aktivitas. Penghapusan data yang sudah dipakai setoran akan ditolak dan disarankan menonaktifkannya.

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
- `app/Http/Middleware/SecurityHeaders.php` — header keamanan untuk semua respons web
- `app/Console/Commands/CreateAdminCommand.php` — pembuatan akun admin pertama di produksi
- `database/migrations` — skema lengkap
- `database/seeders` — kategori sampah (selalu) serta data demo (non-produksi)
- `resources/views/layouts` — layout publik, autentikasi, dan area aplikasi
- `resources/views/components/ui` — komponen antarmuka (tombol, kartu, badge, alert, dll.)
