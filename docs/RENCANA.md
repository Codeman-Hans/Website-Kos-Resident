# RENCANA.md: Sistem Informasi Manajemen Pembayaran Sewa & Data Penghuni Kos

Aplikasi web berbasis Laravel (MVC). Dokumen ini adalah acuan utama. Jika kode berbeda dengan dokumen ini, dokumen ini yang benar.

## Tujuan
Menggantikan pencatatan manual kos: data kamar, pengajuan sewa, verifikasi pembayaran sewa dan listrik, pencatatan pengeluaran, laporan laba-rugi bulanan, dan penanganan komplain fasilitas.

## Aktor dan hak akses

### 1. Calon Penghuni (tanpa login)
- Melihat daftar kamar tersedia (nomor, tipe, fasilitas, harga/bulan)
- Mengisi form pengajuan sewa: nama, no HP, email, kamar, rencana masuk, keterangan
- Status awal pengajuan: menunggu

### 2. Penghuni (login)
- Akun dibuat OTOMATIS saat pengajuan disetujui admin (email dari pengajuan, password awal dikirim/ditampilkan ke admin, wajib ganti password)
- Melihat info kamar dan data sewa sendiri
- Melihat tagihan sewa dan listrik sendiri
- Upload bukti transfer sewa dan listrik
- Memantau status pembayaran sendiri (menunggu, diterima/lunas, ditolak + catatan admin)
- Membuat komplain fasilitas (deskripsi + foto) dan memantau statusnya
- Hanya boleh melihat data miliknya sendiri

### 3. Admin (login, akun dibuat Pemilik)
- Kelola data kamar (CRUD, status: tersedia, terisi, maintenance)
- Kelola data penghuni dan sewa
- Proses pengajuan: setujui atau tolak (catat diproses_oleh dan diproses_at)
- Verifikasi atau tolak bukti pembayaran sewa (catat verified_by, verified_at, catatan_admin)
- Input tagihan listrik per sewa per bulan, verifikasi pembayarannya
- Catat pengeluaran operasional kos
- Tangani komplain (dilaporkan, diproses, selesai)

### 4. Pemilik Kos (login, akun utama)
- Dashboard laporan keuangan bulanan: pemasukan, pengeluaran, laba-rugi
- Rekap seluruh data kamar dan penghuni (hanya lihat)
- Kelola akun Admin: tambah, ubah, nonaktifkan (is_active)

## Alur utama
1. Calon penghuni lihat kamar, ajukan sewa
2. Admin menyetujui, lalu sistem otomatis membuat: user (role penghuni), data penghuni, data sewa. Status kamar menjadi terisi
3. Admin menolak: status ditolak, kamar tetap tersedia
4. Penghuni bayar sewa dan listrik, upload bukti
5. Admin verifikasi, lalu status berubah dan masuk laporan
6. Pemilik melihat laporan laba-rugi bulanan

## Rancangan database (sesuai ERD proposal)

- **users**: id, nama, email (unique), password, is_active, role (pemilik, admin, penghuni)
- **kamar**: id, nomor_kamar (unique), tipe_kamar, fasilitas, harga_per_bulan, status_kamar (tersedia, terisi, maintenance)
- **pengajuan**: id, kamar_id (FK), nama_calon, no_hp, email, keterangan, tanggal_pengajuan, rencana_masuk, status_pengajuan (menunggu, disetujui, ditolak), diproses_oleh (FK users, nullable), diproses_at
- **penghuni**: id, user_id (FK, unique), nama_lengkap, nik (unique), no_hp, alamat_asal, kontak_darurat
- **sewa**: id, pengajuan_id (FK, unique), kamar_id (FK), penghuni_id (FK), tanggal_mulai, tanggal_selesai, harga_sewa, status_sewa (aktif, selesai), pola_bayar (tahunan, semester, bulanan)
- **pembayaran_sewa**: id, sewa_id (FK), tanggal_bayar, periode_mulai, periode_selesai, nominal, bukti_transfer, status_verifikasi (menunggu, diterima, ditolak), catatan_admin, verified_by (FK, nullable), verified_at
- **tagihan_listrik**: id, sewa_id (FK), bulan, tahun, nominal_tagihan, tanggal_bayar, bukti_transfer, status_tagihan (belum_bayar, menunggu_verifikasi, lunas, ditolak), catatan_admin, verified_by (FK, nullable), verified_at. UNIQUE(sewa_id, bulan, tahun)
- **komplain_fasilitas**: id, sewa_id (FK), tanggal_lapor, deskripsi_masalah, foto_bukti, status_penanganan (dilaporkan, diproses, selesai)
- **pengeluaran_kos**: id, user_id (FK), tanggal, kategori, nominal, keterangan

Catatan perbaikan dari ERD: tulis `bukti_transfer` (bukan "tranfer") dan `lunas` (bukan "lunak").

## Aturan teknis wajib
- Struktur MVC Laravel: Model, Controller, Form Request, Policy/Gate, Middleware role
- Setiap route dilindungi middleware sesuai role; penghuni tidak boleh melihat data penghuni lain (cek kepemilikan di Policy)
- Validasi semua input; lindungi dari CSRF, XSS, SQL injection, mass assignment
- Upload bukti dan foto: batasi tipe (jpg, png, pdf) dan ukuran, simpan di storage non-publik atau dengan nama acak
- Akun dengan is_active = false tidak boleh login
- Password di-hash; paksa ganti password pertama untuk akun otomatis
- Operasi persetujuan pengajuan memakai DB transaction
- Tulis feature test untuk tiap alur; jalankan `php artisan test`

## Desain
- Tampilan bersih, responsif (nyaman di HP), konsisten di semua halaman
- Palet warna utama: merah bata (#B85042) dengan krem sebagai latar (sesuai proposal)
- Dashboard tiap role berbeda; navigasi hanya menampilkan menu sesuai role
- Notifikasi status jelas (badge warna untuk menunggu, diterima, ditolak)

## Urutan pengerjaan
1. Audit proyek (tanpa ubah kode)
2. Auth, role, middleware, policy
3. Calon penghuni: daftar kamar dan form pengajuan
4. Admin: kamar, pengajuan (setujui otomatis buat akun), penghuni, sewa
5. Pembayaran sewa dan tagihan listrik (upload, verifikasi)
6. Komplain fasilitas
7. Pengeluaran dan laporan laba-rugi (dashboard pemilik)
8. Perapian desain dan responsif
9. Audit keamanan akhir dan test

## Prompt untuk Antigravity

### Prompt 1: Audit (Mode Planning, jangan ubah kode)
```
Baca seluruh proyek Laravel ini dan file RENCANA.md. Bandingkan kondisi kode dengan rencana.
Buat laporan berisi:
(a) Tabel fitur per aktor: sudah jadi / setengah jadi / belum ada
(b) Perbedaan struktur database (migration/model) dengan rancangan di RENCANA.md
(c) Bug dan kode yang tidak konsisten
(d) Celah keamanan, terutama hak akses antar role dan upload file
(e) Masalah desain/UI dan responsif
(f) Rencana pengerjaan bertahap dan urutan prioritasnya
Jangan ubah kode apa pun dulu.
```

### Prompt tiap tahap
```
Kerjakan HANYA tahap [nomor dan nama tahap] dari RENCANA.md.
Buat rencana dulu dan tunggu persetujuan saya. Setelah disetujui, implementasikan, buat feature test, jalankan php artisan test, lalu laporkan hasilnya.
```
