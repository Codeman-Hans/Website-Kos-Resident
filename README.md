# Kos Residen — Sistem Informasi Manajemen Kos

Aplikasi web **Sistem Informasi Manajemen Kos (Kos Residen)** berbasis Laravel 13 untuk mengelola katalog kamar publik, pengajuan sewa online, pelacakan pengajuan, kontrak sewa, pembayaran sewa & tagihan listrik, komplain fasilitas, pengeluaran operasional, serta laporan keuangan laba-rugi.

## Daftar Peran (Role)
- **Calon Penghuni (Publik):** Melihat katalog kamar, filter harga/status, melihat detail kamar, mengajukan sewa online, dan melacak status pengajuan dengan kode referensi.
- **Penghuni:** Login ke portal penghuni (wajib ganti password pertama kali), melihat info kamar & masa sewa, mengunggah bukti pembayaran sewa per siklus, membayar tagihan listrik, dan mengirim komplain fasilitas.
- **Admin:** Mengelola kamar & galeri properti, menyetujui/menolak pengajuan sewa (otomatis membuat akun penghuni & sewa), memverifikasi pembayaran sewa & tagihan listrik, memproses checkout penghuni, menindaklanjuti komplain, dan mencatat pengeluaran kos.
- **Pemilik:** Melihat dashboard ringkasan, rekap kamar & penghuni, laporan keuangan laba-rugi bulanan/tahunan, mengelola akun Admin, serta melakukan pemulihan password mandiri via email SMTP.

## Kebutuhan Sistem
- **PHP** `>= 8.3`
- **Composer**
- **MySQL / MariaDB**
- **Web Server** (Apache/Nginx atau `php artisan serve` untuk lokal)

## Cara Menjalankan Proyek (Lokal)

1. **Install dependency PHP**
   ```bash
   composer install
   ```

2. **Salin konfigurasi environment**
   ```bash
   cp .env.example .env
   ```
   *(Di Windows PowerShell: `Copy-Item .env.example .env`)*

3. **Generate Application Key**
   ```bash
   php artisan key:generate
   ```

4. **Atur koneksi database & konfigurasi pada `.env`**
   Sesuaikan `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, serta konfigurasi `MAIL_*` (SMTP) dan `BANK_*` bila diperlukan.

5. **Jalankan migrasi dan seeder**
   ```bash
   php artisan migrate --seed
   ```

6. **Buat symlink storage publik *(khusus lingkungan lokal)***
   ```bash
   php artisan storage:link
   ```
   > **Catatan:** Perintah `php artisan storage:link` ditujukan untuk lingkungan **lokal**. Pada shared hosting / server produksi tanpa dukungan symlink CLI, buat symlink manual melalui file manager/cPanel atau sesuaikan konfigurasi server sesuai panduan hosting Anda.

7. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   Buka aplikasi melalui browser di `http://localhost:8000`.

## Akun Demo (Hasil Seeder)

| Role | Email | Password | Sumber Seeder |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@koskos.com` | `admin` | `AdminSeeder` / `DummyDataSeeder` |
| **Penghuni** | `budi@gmail.com` | `081234567890` | `DummyDataSeeder` |
| **Pemilik** | Diatur lewat `PEMILIK_EMAIL` di `.env` | Diatur lewat `PEMILIK_PASSWORD` di `.env` (acak sementara bila kosong, wajib ganti saat login pertama) | `PemilikSeeder` |
