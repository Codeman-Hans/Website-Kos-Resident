# Kos Residen — Sistem Informasi Manajemen Kos

Aplikasi web **Sistem Informasi Manajemen Kos (Kos Residen)** berbasis Laravel 13 untuk mengelola katalog kamar publik, pengajuan sewa online, pelacakan pengajuan, kontrak sewa, pembayaran sewa & tagihan listrik, komplain fasilitas, pengeluaran operasional, serta laporan keuangan laba-rugi.

**Tautan Situs:** https://kosanresident.kesug.com

## Fitur Utama per Peran
- **Pengunjung (Calon Penghuni):** Melihat katalog kamar, filter harga dan status ketersediaan, melihat detail kamar, mengajukan sewa online, dan melacak status pengajuan menggunakan kode referensi.
- **Penghuni:** Login ke portal penghuni (wajib ganti password pertama kali), melihat informasi kamar dan masa sewa, mengunggah bukti pembayaran sewa per siklus, membayar tagihan listrik, serta mengirim komplain fasilitas.
- **Admin:** Mengelola kamar dan galeri properti, menyetujui/menolak pengajuan sewa (otomatis membuat akun penghuni dan kontrak sewa), memverifikasi pembayaran sewa dan tagihan listrik, memproses checkout penghuni, menindaklanjuti komplain, dan mencatat pengeluaran kos.
- **Pemilik:** Melihat dashboard ringkasan, rekap kamar dan penghuni, laporan keuangan laba-rugi bulanan/tahunan, mengelola akun Admin, serta melakukan pemulihan password mandiri via email SMTP.

## Teknologi yang Digunakan
- **Backend:** Laravel Framework (`^13.17`)
- **Bahasa:** PHP (`>= 8.3`, diuji & dijalankan pada PHP `8.4` / `8.5`)
- **Database:** MySQL / MariaDB
- **Frontend:** Blade, Bootstrap 5, Bootstrap Icons, Vite

## Cara Instalasi Lokal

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

7. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   Buka aplikasi melalui browser di `http://localhost:8000`.

## Catatan Hosting
Aplikasi ini di-hosting menggunakan **InfinityFree** (layanan gratis), sehingga respon awal dapat terasa sedikit lambat saat pertama kali dibuka.

## Akun Demo
Akun demo untuk setiap peran (admin, pemilik, penghuni) diberikan secara terpisah kepada penilai.
