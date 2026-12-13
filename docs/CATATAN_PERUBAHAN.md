# Catatan Perubahan — Perbaikan agar sesuai PDF rancangan

## Cara menjalankan setelah menimpa file
```bash
composer install                 # jika folder vendor belum ada
cp .env.example .env             # jika belum punya .env, lalu php artisan key:generate
php artisan migrate:fresh --seed # WAJIB: database.sqlite lama masih skema users versi awal
php artisan storage:link         # WAJIB: agar bukti transfer & foto komplain bisa dibuka
php artisan serve
```
Login admin dari seeder: `admin@koskos.com` / `admin`.

## 1. Bug ACC pengajuan (PengajuanController)
- NIK placeholder `'-'` melanggar UNIQUE pada ACC ke-2 -> sekarang `BELUM-ISI-{id}` (unik).
- Seluruh proses ACC dibungkus `DB::transaction` (tidak ada data setengah jadi).
- Cek kamar masih `tersedia` & email belum dipakai sebelum membuat akun.
- Password awal acak 8 karakter (bukan nomor HP); ditampilkan SEKALI di pesan sukses.
- Tombol **Tolak** ditambahkan. Status `disetujui` tidak bisa diatur manual lewat form edit/tambah.
- Pengajuan yang sudah disetujui tidak bisa diedit/dihapus.

## 2. Calon Penghuni (tanpa login)
- `/` = daftar kamar tersedia, `/ajukan-sewa` = form pengajuan (throttle 10/menit).
- Registrasi mandiri (`/register`) dimatikan; akun penghuni hanya dari ACC admin.

## 3. Portal Penghuni (`/portal/...`, role penghuni)
- Unggah bukti bayar sewa, unggah bukti bayar listrik per tagihan, lapor komplain + foto.
- File disimpan di `storage/app/public` (jpg/png/pdf, maks 2 MB), data otomatis terikat ke sewa aktif.
- Dashboard penghuni menampilkan status pembayaran, tagihan, dan komplain.

## 4. Audit verifikasi
- `verified_by` / `verified_at` otomatis terisi saat admin mengubah status pembayaran/tagihan.
- Admin tidak lagi mengetik "nama file" bukti; berkas asli tampil di halaman detail/edit.

## Perbaikan kecil lainnya
- `PengeluaranKos.user_id` otomatis = admin yang login.
- Validasi `exists:`/`in:`/`unique` pada kamar, pembayaran, tagihan, komplain (tidak lagi error 500 mentah).
- Kamar/penghuni yang punya riwayat tidak bisa dihapus (pesan jelas, bukan error FK).

## Belum dikerjakan
- Aktor **Pemilik Kos** + laporan laba-rugi bulanan (pemasukan - pengeluaran) di dashboard.
