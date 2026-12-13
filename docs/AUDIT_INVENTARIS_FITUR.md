# LAPORAN AUDIT INVENTARIS SELURUH FITUR WEBSITE db_sewakos
**Dokumen Acuan Utama:** `RENCANA.md`  
**Laporan Sebelumnya:** `AUDIT_FINAL02.md`  
**Waktu Pelaksanaan Audit:** 5 November 2026  
**Sifat Pemeriksaan:** Read-Only Audit (Tanpa perubahan kode, database, skema, atau konfigurasi)

---

## 1. KONDISI PROYEK SAAT AUDIT

| Parameter | Hasil Pemeriksaan Aktual |
|---|---|
| **Git Branch** | `master` |
| **Commit HEAD** | `85167bb` (*Penyempurnaan PAY-02: Petunjuk Transfer dan Kontak Admin*) |
| **Status Working Tree** | Bersih (*clean*), tidak ada perubahan uncommitted atau untracked files |
| **Framework & Versi** | **Laravel 13.35.0** (PHP `^8.3`) |
| **CSS / UI Framework** | **Bootstrap 5.3.3** via CDN (`https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/...`) |
| **Database Produksi** | MySQL via XAMPP (konfigurasi di `.env`) |
| **Koneksi Database Test** | SQLite In-Memory (`:memory:`) via `phpunit.xml` (aman, tidak menyentuh database operasional) |
| **Hasil Test Suite Otomatis** | **196 tests / 196 passed / 775 assertions** (100% lulus, 0 gagal) |
| **Konfigurasi Payment (.env)** | Tersedia di `config/payment.php`, variabel di `.env.example`: `BANK_NAME`, `BANK_ACCOUNT_NUMBER`, `BANK_ACCOUNT_HOLDER`, `ADMIN_WHATSAPP` |

---

## 2. RINGKASAN SELURUH FITUR & INVENTARIS SISTEM

Kategori Status:
1. **SUDAH ADA DAN TERUJI:** Implementasi ada dan didukung test otomatis Feature/Unit.
2. **SUDAH ADA, BELUM TERUJI BROWSER:** Implementasi kode lengkap & test logic lulus, namun interaksi visual browser (render canvas, window.print, modal/collapse) perlu verifikasi browser manual.
3. **BARU SEBAGIAN:** Implementasi ada namun alur terputus atau komponen pendukung belum lengkap.
4. **BELUM ADA:** Tidak ditemukan route, controller, atau logika pendukung.
5. **PERLU DIPERIKSA:** Memerlukan konfirmasi atau mitigasi khusus.

### Tabel Matriks Fitur Keseluruhan

| Modul | Nama Fitur | Role Pengguna | Route | Controller / View | Status | Bukti Implementasi / Tes | Catatan |
|---|---|---|---|---|---|---|---|
| **Publik** | Halaman Utama / Katalog Kamar | Pengunjung / Publik | `GET /` (`public.kamar`) | `PublicController@kamar` -> `public/kamar.blade.php` | **SUDAH ADA DAN TERUJI** | `CalonPenghuniTest` (11 tests pass) | Menampilkan kamar berstatus 'tersedia' |
| **Publik** | Detail Fasilitas & Harga Kamar | Pengunjung / Publik | `GET /` | `public/kamar.blade.php`, `kamar-illustration.blade.php` | **SUDAH ADA DAN TERUJI** | `CalonPenghuniTest::test_katalog_hanya_menampilkan_kamar_tersedia` | Ilustrasi svg tipe kamar, badge fasilitas |
| **Publik** | Filter / Pencarian Kamar | Pengunjung / Publik | - | - | **BELUM ADA** | Tidak ada form search / query filter di controller | Menampilkan semua kamar tersedia diurutkan nomor kamar |
| **Publik** | Form Pengajuan Sewa | Calon Penghuni | `GET /ajukan-sewa` (`public.pengajuan.form`) | `PublicController@formPengajuan` -> `public/pengajuan.blade.php` | **SUDAH ADA DAN TERUJI** | `CalonPenghuniTest::test_halaman_form_pengajuan_bisa_diakses` | Dropdown kamar dengan preview JS otomatis |
| **Publik** | Kirim Pengajuan Sewa | Calon Penghuni | `POST /ajukan-sewa` (`public.pengajuan.kirim`) | `PublicController@kirimPengajuan`, `PengajuanPublicRequest` | **SUDAH ADA DAN TERUJI** | `CalonPenghuniTest::test_pengajuan_berhasil_disimpan` | Status otomatis 'menunggu', rate limit `throttle:10,1` |
| **Publik** | Cek Status Pengajuan Mandiri | Calon Penghuni | - | - | **BELUM ADA** | Tidak ada route lacak status pengajuan calon | Calon hanya melihat pesan flash sukses setelah submit |
| **Publik** | Kontak WhatsApp Calon Penghuni | Calon Penghuni | - | - | **BARU SEBAGIAN** | Text statis di Blade pengajuan & katalog ("Hubungi via WA") | Tidak ada link tombol `wa.me` langsung di navbar/halaman publik |
| **Admin** | Dashboard Admin | Admin | `GET /dashboard` | `DashboardController@index` -> `dashboard-admin.blade.php` | **SUDAH ADA DAN TERUJI** | `RoleMatrixSecurityTest`, `AdminPengajuanTest` | Menampilkan ringkasan kamar, pengajuan menunggu, pendapatan sewa |
| **Admin** | Kelola Data Kamar (CRUD) | Admin | `resource /kamar` | `KamarController` -> `kamar/*` | **SUDAH ADA DAN TERUJI** | `AdminKamarTest` | Lengkap: index, create, store, show, edit, update, destroy |
| **Admin** | Pengelolaan Status Kamar | Admin | `PUT /kamar/{id}` | `KamarController@update`, `KamarRequest` | **SUDAH ADA DAN TERUJI** | `AdminKamarTest` | Pilihan status: tersedia, terisi, maintenance |
| **Admin** | Daftar Pengajuan Sewa | Admin | `GET /pengajuan` | `PengajuanController@index` -> `pengajuan/index.blade.php` | **SUDAH ADA DAN TERUJI** | `AdminPengajuanTest` | Pagination 10 data, relasi kamar & pemroses |
| **Admin** | Detail & Edit Pengajuan | Admin | `GET /pengajuan/{id}`, `edit` | `PengajuanController@show/edit` | **SUDAH ADA DAN TERUJI** | `AdminPengajuanTest` | Pengajuan disetujui terkunci tidak bisa diubah |
| **Admin** | ACC Pengajuan (Buat Akun Otomatis) | Admin | `POST /pengajuan/{id}/acc` | `PengajuanController@acc` | **SUDAH ADA DAN TERUJI** | `AdminPengajuanTest::test_acc_pengajuan_membuat_akun_penghuni_dan_sewa` | DB Transaction atomik: create User, Penghuni, Sewa, update Kamar 'terisi' |
| **Admin** | Tolak Pengajuan | Admin | `POST /pengajuan/{id}/tolak` | `PengajuanController@tolak` | **SUDAH ADA DAN TERUJI** | `AdminPengajuanTest::test_tolak_pengajuan` | Update status 'ditolak', kamar tetap tersedia |
| **Admin** | Kelola Data Penghuni (CRUD) | Admin | `resource /penghuni` | `PenghuniController` -> `penghuni/*` | **SUDAH ADA DAN TERUJI** | `AdminPenghuniTest` | NIK placeholder `BELUM-ISI-{id}` wajib dilengkapi Admin di menu ini |
| **Admin** | Kelola Data Sewa (CRUD) | Admin | `resource /sewa` | `SewaController` -> `sewa/*` | **SUDAH ADA DAN TERUJI** | `AdminSewaTest` | Relasi penghuni & kamar, pola bayar bulanan/tahunan |
| **Admin** | Input Pembayaran Sewa Manual | Admin | `resource /pembayaran_sewa` | `PembayaranSewaController` | **SUDAH ADA DAN TERUJI** | `AdminPembayaranSewaTest` | Untuk pembayaran langsung/tunai di kantor |
| **Admin** | Verifikasi Pembayaran Sewa | Admin | `POST /pembayaran_sewa/{id}/verifikasi` | `PembayaranSewaController@verifikasi` | **SUDAH ADA DAN TERUJI** | `AdminPembayaranSewaTest::test_verifikasi_terima_dan_tolak` | Ubah status: diterima / ditolak + catatan admin |
| **Admin** | Input & Kelola Tagihan Listrik | Admin | `resource /tagihan_listrik` | `TagihanListrikController` | **SUDAH ADA DAN TERUJI** | `AdminTagihanListrikTest` | Input tagihan per kontrak sewa per bulan/tahun |
| **Admin** | Verifikasi Pembayaran Listrik | Admin | `POST /tagihan_listrik/{id}/verifikasi` | `TagihanListrikController@verifikasi` | **SUDAH ADA DAN TERUJI** | `AdminTagihanListrikTest::test_verifikasi_tagihan_listrik` | Status: lunas / ditolak + pengisian tanggal_bayar |
| **Admin** | Kelola & Tangani Komplain | Admin | `resource /komplain_fasilitas`, `PATCH /status` | `KomplainFasilitasController` | **SUDAH ADA DAN TERUJI** | `AdminKomplainTest` | Status: dilaporkan -> diproses -> selesai |
| **Admin** | Catat Pengeluaran Kos | Admin | `resource /pengeluaran_kos` | `PengeluaranKosController` | **SUDAH ADA DAN TERUJI** | `AdminPengeluaranKosTest` | Kategori, nominal, tanggal, keterangan |
| **Penghuni** | Dashboard Penghuni | Penghuni | `GET /dashboard` | `DashboardController@index` -> `dashboard-penghuni.blade.php` | **SUDAH ADA DAN TERUJI** | `PenghuniPembayaranTest`, `PaymentInstructionTest` | Ringkasan kamar aktif, tagihan listrik, riwayat sewa & komplain |
| **Penghuni** | Informasi Kamar & Sewa Aktif | Penghuni | `GET /dashboard` | `dashboard-penghuni.blade.php` | **SUDAH ADA DAN TERUJI** | `PenghuniPembayaranTest` | Nomor kamar, tipe, tarif, fasilitas |
| **Penghuni** | Upload Bukti Bayar Sewa | Penghuni | `GET|POST /portal/pembayaran` | `PenghuniPortalController@bayarSewaStore` | **SUDAH ADA DAN TERUJI** | `PenghuniPembayaranTest::test_penghuni_dapat_mengunggah_bukti_transfer` | Storage privat, anti-duplikat periode berjalan |
| **Penghuni** | Riwayat & Status Pembayaran Sewa | Penghuni | `GET /dashboard` | `dashboard-penghuni.blade.php` | **SUDAH ADA DAN TERUJI** | `PenghuniPembayaranTest` | Status: Menunggu / Diterima / Ditolak (+ catatan admin) |
| **Penghuni** | Petunjuk Transfer Bank (Sewa) | Penghuni | `GET /portal/pembayaran/create` | `portal/bayar-sewa.blade.php` | **SUDAH ADA, BELUM TERUJI BROWSER** | `PaymentInstructionTest` (6 tests pass) | Collapse panel Bootstrap 5, ambil data dari `config('payment.*')` |
| **Penghuni** | Petunjuk Transfer Bank (Listrik) | Penghuni | `GET /dashboard` | `dashboard-penghuni.blade.php` | **SUDAH ADA, BELUM TERUJI BROWSER** | `PaymentInstructionTest` | Collapse panel accordion di atas tabel tagihan listrik |
| **Penghuni** | Upload Bukti Bayar Tagihan Listrik | Penghuni | `POST /portal/tagihan/{id}/bayar` | `PenghuniPortalController@bayarTagihan` | **SUDAH ADA DAN TERUJI** | `PenghuniTagihanTest::test_penghuni_bisa_upload_bukti_bayar_listrik` | Proteksi kepemilikan tagihan & file lama dibersihkan |
| **Penghuni** | Pengajuan Komplain Fasilitas | Penghuni | `GET|POST /portal/komplain` | `PenghuniPortalController@komplainStore` | **SUDAH ADA DAN TERUJI** | `PenghuniKomplainTest::test_penghuni_dapat_mengirim_komplain` | Upload foto opsional ke storage privat |
| **Penghuni** | Tombol WhatsApp "Hubungi Admin" | Penghuni | Di navbar `layouts/main.blade.php` | `main.blade.php` | **SUDAH ADA, BELUM TERUJI BROWSER** | Inspeksi kode Blade + config test | Membuka link `https://wa.me/{nomor}` di tab baru |
| **Penghuni** | Akses & Streaming Berkas Privat | Penghuni | `GET /berkas/*` | `BerkasController` | **SUDAH ADA DAN TERUJI** | `BerkasSecurityTest` | Akses terkunci: hanya pemilik sewa, admin, & pemilik kos |
| **Pemilik** | Dashboard Pemilik & Statistik | Pemilik | `GET /dashboard` | `DashboardController@index` -> `dashboard-pemilik.blade.php` | **SUDAH ADA DAN TERUJI** | `PemilikDashboardTest` | Total kamar, terisi, tersedia, okupansi %, komplain aktif |
| **Pemilik** | Grafik Keuangan & Okupansi (Chart.js) | Pemilik | `GET /dashboard` | `dashboard-pemilik.blade.php`, local Chart.js v4.6.1 | **SUDAH ADA, BELUM TERUJI BROWSER** | `PemilikDashboardTest` (tes lolos data JSON) | Bar & line chart keuangan + doughnut chart okupansi |
| **Pemilik** | Laporan Keuangan Detail | Pemilik | `GET /pemilik/laporan` | `PemilikController@laporan` -> `pemilik/laporan.blade.php` | **SUDAH ADA DAN TERUJI** | `PemilikDashboardTest`, `Tahap7SecurityTest` | Filter per tahun/bulan, rincian sewa, listrik, pengeluaran |
| **Pemilik** | Cetak Laporan (Window Print) | Pemilik | `GET /pemilik/laporan` | `pemilik/laporan.blade.php` | **SUDAH ADA, BELUM TERUJI BROWSER** | Inspeksi Blade `@media print` | Tombol `window.print()`, layout kop resmi & tanda tangan |
| **Pemilik** | Ekspor Laporan ke PDF Server-Side | Pemilik | - | - | **BELUM ADA** | Tidak ada package `barryvdh/laravel-dompdf` di `composer.json` | Mengandalkan fitur *Print to PDF* bawaan browser dari tampilan print |
| **Pemilik** | Rekap Kamar & Penghuni | Pemilik | `GET /pemilik/kamar`, `penghuni` | `PemilikController@rekapKamar/rekapPenghuni` | **SUDAH ADA DAN TERUJI** | `RoleMatrixSecurityTest` | Read-only rekap status kamar dan riwayat sewa penghuni |
| **Pemilik** | Kelola Akun Admin (CRUD + Status) | Pemilik | `resource /pemilik/admin`, `toggle-active` | `PemilikController@adminIndex/adminStore/toggleActive` | **SUDAH ADA DAN TERUJI** | `PemilikKelolaAdminTest` | Tambah admin, reset status `is_active` |
| **Sistem** | Login & Logout | Semua Role | `GET|POST /login`, `POST /logout` | `AuthenticatedSessionController` | **SUDAH ADA DAN TERUJI** | `AuthenticationTest` | Redirect otomatis ke dashboard sesuai role |
| **Sistem** | Wajib Ganti Password Pertama Kali | Penghuni & Admin Baru | `GET|POST /ganti-password` | `EnsurePasswordChanged`, `GantiPasswordController` | **SUDAH ADA DAN TERUJI** | `AuthStage2Test` | Pengguna dengan `force_change_password=true` terkurung sampai ganti password |
| **Sistem** | Profil & Ubah Password Mandiri | Semua Role | `GET|PATCH /profile`, `PUT /password` | `ProfileController` -> `profile/edit.blade.php` | **SUDAH ADA DAN TERUJI** | `ProfileTest` | Terintegrasi tema Bootstrap bata-krem |
| **Sistem** | Registrasi Mandiri Publik | Pengunjung | - | - | **SENGAJA DIHAPUS** | `routes/auth.php` (route register dinonaktifkan) | Sesuai `RENCANA.md`, akun dibuat otomatis oleh sistem saat pengajuan di-ACC |

---

## 3. DAFTAR FITUR PER ROLE & KELENGKAPANNYA

### 1. PENGUNJUNG / PUBLIK
- **Tersedia & Berfungsi:**
  - Halaman katalog publik (`/`) menampilkan seluruh kamar dengan status `tersedia`.
  - Informasi harga per bulan, tipe kamar, nomor kamar, dan daftar fasilitas (dengan penguraian otomatis koma/newline menjadi tag badge).
  - Banner hero kos ("Temukan Kamar Kos Nyaman & Siap Huni") dengan counter kamar siap huni.
  - Ilustrasi SVG dinamis untuk tipe kamar (Standar, Deluxe, Suite).
  - Tombol aksi langsung "Ajukan Sewa Kamar Ini" yang membawa parameter `?kamar={id}` ke halaman form.
- **Kekurangan / Belum Ada:**
  - Belum ada filter/pencarian kamar (misal: filter berdasarkan harga, tipe kamar, atau fasilitas).
  - Belum ada halaman terpisah untuk *Detail Kamar* lengkap (semua info diringkas di kartu katalog).
  - Belum ada tombol link langsung WhatsApp Admin di halaman publik/navbar publik.

### 2. CALON PENGHUNI
- **Tersedia & Berfungsi:**
  - Akses form pengajuan sewa tanpa perlu login (`/ajukan-sewa`).
  - Pemilihan kamar otomatis terpilih jika datang dari katalog kamar, atau dipilih lewat dropdown yang dilengkapi preview JavaScript (tipe, harga, fasilitas).
  - Form meminta: Nama Lengkap (`nama_calon`), Nomor HP/WhatsApp (`no_hp`), Email (`email` - opsional), Rencana Tanggal Masuk (`rencana_masuk` - opsional), dan Keterangan Tambahan (`keterangan` - opsional).
  - Validasi ketat via `PengajuanPublicRequest`: kamar harus berstatus `tersedia`, tanggal tidak boleh lampau, regex nomor HP valid, email harus unik jika diisi.
  - Rate limiting `throttle:10,1` untuk mencegah spam submission.
  - Status pengajuan otomatis diset server ke `menunggu`.
  - Notifikasi flash sukses setelah kirim: *"Pengajuan sewa berhasil dikirim. Pengelola kos akan memeriksa pengajuan kamu dan segera menghubungi."*
- **Kekurangan / Belum Ada:**
  - Tidak ada fitur pelacakan status pengajuan mandiri oleh calon penghuni (misal: halaman cek status menggunakan no HP atau kode pengajuan).
  - Tidak ada notifikasi otomatis (SMS/WhatsApp API/Email) saat pengajuan disetujui atau ditolak. Calon penghuni sepenuhnya bergantung pada Admin yang menghubungi secara manual via kontak telepon/WhatsApp.

### 3. ADMIN
- **Tersedia & Berfungsi:**
  - Dashboard Admin berisi widget statistik: kamar tersedia, kamar terisi, kamar maintenance, pengajuan menunggu review, dan total pendapatan sewa yang terverifikasi.
  - Manajemen Kamar lengkap (CRUD): tambah nomor kamar baru, ubah harga/fasilitas, set status (`tersedia`, `terisi`, `maintenance`).
  - Manajemen Pengajuan Sewa: tabel daftar pengajuan dengan badge status, detail pengajuan, tombol **ACC** dan **Tolak**.
  - **Mekanisme ACC Otomatis (Transaction Atomik):**
    - Mengunci baris kamar & pengajuan (`lockForUpdate`).
    - Membuat akun `User` baru (role `penghuni`, password acak 8 karakter, `force_change_password = true`).
    - Membuat data profil `Penghuni` (NIK diberi placeholder `BELUM-ISI-{id}`).
    - Membuat data `Sewa` aktif (mulai dari rencana masuk atau hari ini).
    - Mengubah status `Kamar` menjadi `terisi`.
    - Menampilkan kredensial login (email & password acak) di alert sukses Admin untuk dicatat dan diberikan kepada penghuni secara manual.
  - Manajemen Data Penghuni (CRUD): mengelola NIK resmi, alamat asal, nomor HP, kontak darurat.
  - Manajemen Sewa (CRUD): pantau tanggal mulai/selesai sewa, pola bayar, status aktif/selesai.
  - Input & Verifikasi Pembayaran Sewa: melihat berkas bukti transfer, tombol **Terima** atau **Tolak** disertai pengisian catatan alasan penolakan.
  - Manajemen Tagihan Listrik: membuat tagihan per sewa per bulan/tahun, input nominal tagihan, dan verifikasi bukti transfer listrik (status menjadi `lunas` dan mencatat `tanggal_bayar`).
  - Manajemen Komplain Fasilitas: melihat keluhan penghuni, foto bukti fasilitas rusak, dan mengubah status penanganan (`dilaporkan` -> `diproses` -> `selesai`).
  - Pencatatan Pengeluaran Kos: mencatat biaya operasional, utilitas, atau perbaikan kos.
- **Kekurangan / Belum Ada:**
  - Kredensial akun penghuni baru hanya muncul sekali di flash message admin; tidak ada fitur "Kirim Kredensial via WA/Email" secara otomatis.

### 4. PENGHUNI
- **Tersedia & Berfungsi:**
  - Dashboard Penghuni khusus: menampilkan kamar aktif, tarif sewa, riwayat pembayaran sewa, tabel tagihan listrik bulanan, dan riwayat komplain fasilitas.
  - Upload Bukti Bayar Sewa (`/portal/pembayaran/create`): input tanggal bayar, nominal, periode sewa, upload berkas gambar/PDF. Dilindungi validasi anti-duplikasi periode.
  - Upload Bukti Bayar Tagihan Listrik: form upload langsung pada baris tagihan yang berstatus `belum_bayar` atau `ditolak`.
  - Petunjuk Transfer: panel accordion berisi Bank, Nomor Rekening, dan Nama Pemilik Rekening dari konfigurasi sistem.
  - Lapor Komplain Fasilitas (`/portal/komplain/create`): input deskripsi masalah dan unggah foto bukti kerusakan.
  - Tombol WhatsApp "Hubungi Admin": tombol hijau di navbar yang langsung membuka chat WhatsApp ke admin kos sesuai nomor di `config/payment.php`.
  - Unduh/Lihat Berkas: Penghuni dapat membuka bukti transfer dan foto komplain miliknya secara aman via streaming berkas privat.
  - Pengaturan Akun: ubah nama, email, dan password mandiri di menu Profil.
- **Kekurangan / Belum Ada:**
  - Riwayat sewa lampau: saat ini dashboard penghuni hanya mengambil 1 kontrak sewa yang berstatus `aktif`. Jika sewa sudah selesai, riwayat lama belum memiliki tab arsip khusus bagi penghuni.

### 5. PEMILIK
- **Tersedia & Berfungsi:**
  - Dashboard Pemilik dengan filter tahun dan bulan (atau semua bulan).
  - Ringkasan KPI: Pemasukan Sewa, Pemasukan Listrik, Total Pemasukan, Total Pengeluaran, Laba/Rugi Bersih.
  - Statistik Okupansi: Total kamar, kamar terisi, kamar tersedia, kamar maintenance, % okupansi, jumlah penghuni aktif, komplain aktif, dan antrean verifikasi pembayaran.
  - Visualisasi Grafik (Chart.js):
    1. `chartKeuangan`: Kombinasi Bar Chart (Pemasukan vs Pengeluaran) dengan Line Chart Overlay (Tren Laba/Rugi 12 bulan).
    2. `chartOkupansi`: Doughnut Chart perbandingan kamar terisi, tersedia, dan maintenance.
  - Laporan Keuangan Terinci (`/pemilik/laporan`): daftar transaksi sewa diterima, tagihan listrik lunas, dan pengeluaran kos.
  - Fitur Cetak Laporan Resmi: tombol `window.print()` dengan stylesheet `@media print`, kop surat resmi kos, waktu cetak, dan kolom tanda tangan/pengesahan pemilik.
  - Rekap Kamar & Rekap Penghuni: rekap data komprehensif seluruh kamar dan seluruh penghuni kos beserta riwayat sewanya (akses read-only).
  - Kelola Akun Admin (`/pemilik/admin`): membuat akun admin baru, mengedit data admin, dan toggle aktif/nonaktif akun admin (`is_active`).
- **Kekurangan / Belum Ada:**
  - Ekspor PDF murni server-side (misal menggunakan library DomPDF/Snappy) belum ada; saat ini ekspor PDF dilakukan pengguna dengan memilih *"Save as PDF"* pada dialog browser print.

---

## 4. ALUR PENGGUNA LENGKAP: DARI PENGUNJUNG HINGGA PENGHUNI AKTIF

```mermaid
flowchart TD
    A[Pengunjung buka Katalog Kamar /] --> B[Pilih Kamar & Klik Ajukan Sewa]
    B --> C[Isi Form Pengajuan Sewa di /ajukan-sewa]
    C -->|Submit Form| D[(Tersimpan di Tabel Pengajuan: status 'menunggu')]
    D --> E[Pemberitahuan Flash Sukses ke Calon Penghuni]
    
    subgraph Proses Admin
        D --> F[Admin buka Menu Pengajuan di /pengajuan]
        F --> G{Keputusan Admin}
        G -->|Tolak| H[Status Pengajuan jadi 'ditolak']
        G -->|ACC| I[Transaksi DB Atomik: Buat User, Penghuni, Sewa, Kamar 'terisi']
        I --> J[Flash Message Muncul di Layar Admin: Email & Password Sementara]
    end
    
    subgraph Jembatan Komunikasi
        J -.->|MANUAL: Admin menghubungi Calon via WA/Telp| K[Calon Penghuni menerima kredensial]
    end
    
    subgraph Aktivasi Akun Penghuni
        K --> L[Penghuni Login pertama kali di /login]
        L --> M{force_change_password == true?}
        M -->|Ya| N[Terkurung di /ganti-password: Wajib buat password baru]
        N --> O[Masuk Dashboard Penghuni]
    end
    
    subgraph Siklus Hunian & Pembayaran
        O --> P[Unggah Bukti Bayar Sewa / Listrik]
        P --> Q[Admin Verifikasi Pembayaran]
        Q -->|Diterima| R[(Data Masuk Laporan Keuangan Pemilik)]
    end
```

### Evaluasi Tahapan Alur:
1. **Pengunjung → Calon Penghuni → Pengajuan:** ✅ **LENGKAP & BERJALAN** (Formulir publik, validasi, preview JavaScript, anti-spam throttle).
2. **Pengajuan → Pemeriksaan Admin → ACC / Tolak:** ✅ **LENGKAP & AMAN** (Transaksi atomik, row lock, pencegahan sewa ganda).
3. **Pemberitahuan Akun Baru ke Penghuni:** ⚠️ **BARU SEBAGIAN (MANUAL)**. Kredensial dibuat sistem, tetapi penyampaian password sementara ke penghuni bergantung pada tindakan manual Admin menyalin dari layar lalu mengirimkannya via WhatsApp/telepon pribadi.
4. **Aktivasi Akun & Login:** ✅ **LENGKAP & KETAT** (Middleware `force.change` mengunci user sampai password baru dibuat).
5. **Pembayaran & Verifikasi:** ✅ **LENGKAP & AMAN** (Storage privat, otorisasi download berkas, pencatatan verifikator).
6. **Laporan & Rekap Pemilik:** ✅ **LENGKAP & KONSISTEN** (Perhitungan berbasis kas terealisasi).

---

## 5. PEMBAYARAN, KOMUNIKASI, DAN NOTIFIKASI

### Pembayaran
- **Sistem Pembayaran:** **100% Transfer Manual ke Rekening Bank**.
- **Instruksi Rekening:** Mengambil data dari `config/payment.php` (`bank_name`, `account_number`, `account_holder`). Terdapat fallback jika konfigurasi belum diisi.
- **Payment Gateway / Otomatisasi Bank:** ❌ **BELUM ADA** (Tidak ada integrasi Midtrans, Xendit, Tripay, atau mutasi bank otomatis).
- **QRIS Dinamis / Statis:** ❌ **BELUM ADA** (Belum ada upload gambar QRIS atau QRIS dinamis).
- **Integritas Pembayaran:** ✅ **SANGAT BAIK**. Penghuni tidak dapat mengajukan pembayaran sewa berulang untuk periode yang sama jika pengajuan sebelumnya masih berstatus `menunggu` atau `diterima`.

### Komunikasi & WhatsApp
- **Tombol WhatsApp Penghuni:** ✅ **SUDAH ADA** di navbar Penghuni (`layouts/main.blade.php`), mengambil nomor dari `config('payment.admin_whatsapp')`. Membuka URL `https://wa.me/{nomor}`.
- **Tombol WhatsApp Publik:** ❌ **BELUM ADA LINK LANGSUNG**. Halaman publik hanya memuat teks promosi *"Konfirmasi Cepat via WhatsApp"*, namun belum ada tombol mengarah ke nomor admin.
- **Template Pesan Otomatis (Pre-filled Text):** ❌ **BELUM ADA**. Tautan WhatsApp saat ini hanya membuka chat kosong tanpa parameter `?text=...`.

### Email & Notifikasi
- **Notifikasi Email Otomatis:** ❌ **BELUM ADA**. Tidak ada Mailable, Notification class, atau pemanggilan `Mail::send()` saat pengajuan masuk, pengajuan disetujui, tagihan terbit, atau pembayaran diverifikasi.
- **Konfigurasi SMTP:** Di file `phpunit.xml` menggunakan driver `array`. Di `.env` default Laravel belum diarahkan ke provider SMTP aktif.
- **Status Notifikasi Sistem:** Seluruh notifikasi dalam sistem saat ini berbasis **Flash Message (Alert)** dan badge status di tabel dashboard masing-masing pengguna.

---

## 6. DATABASE DAN LAPORAN

### Skema Tabel (14 Migrasi Database)

```mermaid
erDiagram
    users ||--o| penghuni : "has one"
    users ||--o{ berkas : "owns"
    kamar ||--o{ sewa : "has"
    kamar ||--o{ pengajuan : "assigned to"
    penghuni ||--o{ sewa : "has"
    sewa ||--o{ pembayaran_sewa : "records"
    sewa ||--o{ tagihan_listrik : "billed"
    sewa ||--o{ komplain_fasilitas : "reports"
    users ||--o{ pengeluaran_kos : "recorded by"
```

1. **`users`:** Autentikasi, role (`pemilik`, `admin`, `penghuni`), `is_active`, `force_change_password`.
2. **`kamar`:** Master kamar kos, `nomor_kamar`, `tipe_kamar`, `harga_per_bulan`, `fasilitas`, `status_kamar` (`tersedia`, `terisi`, `maintenance`).
3. **`pengajuan`:** Data pendaftaran dari publik, `nama_calon`, `no_hp`, `email`, `kamar_id`, `rencana_masuk`, `status_pengajuan` (`menunggu`, `disetujui`, `ditolak`), `diproses_oleh`, `diproses_at`.
4. **`penghuni`:** Data demografi penghuni, `user_id`, `nama_lengkap`, `nik`, `no_hp`, `alamat_asal`, `kontak_darurat`.
5. **`sewa`:** Kontrak sewa kamar, `pengajuan_id`, `kamar_id`, `penghuni_id`, `tanggal_mulai`, `tanggal_selesai`, `harga_sewa`, `pola_bayar`, `status_sewa` (`aktif`, `selesai`).
6. **`pembayaran_sewa`:** Transaksi sewa, `sewa_id`, `tanggal_bayar`, `periode_mulai`, `periode_selesai`, `nominal`, `bukti_transfer`, `status_verifikasi` (`menunggu`, `diterima`, `ditolak`), `catatan_admin`, `verified_by`, `verified_at`.
7. **`tagihan_listrik`:** Tagihan utilitas, `sewa_id`, `bulan`, `tahun`, `nominal_tagihan`, `tanggal_bayar`, `bukti_transfer`, `status_tagihan` (`belum_bayar`, `menunggu_verifikasi`, `lunas`, `ditolak`), `catatan_admin`, `verified_by`, `verified_at`. Unique key pada `(sewa_id, bulan, tahun)`.
8. **`komplain_fasilitas`:** Tiket keluhan, `sewa_id`, `tanggal_lapor`, `deskripsi_masalah`, `foto_bukti`, `status_penanganan` (`dilaporkan`, `diproses`, `selesai`).
9. **`pengeluaran_kos`:** Pengeluaran operasional, `user_id`, `tanggal`, `kategori`, `nominal`, `keterangan`.

### Konsistensi Perhitungan Keuangan
- **Pemasukan:** Hanya menghitung `pembayaran_sewa` berstatus `diterima` + `tagihan_listrik` berstatus `lunas` (dengan `tanggal_bayar` terisi).
- **Pengeluaran:** Seluruh data pada tabel `pengeluaran_kos`.
- **Laba-Rugi:** `Pemasukan - Pengeluaran`.
- **Status:** **100% Konsisten** dengan rancangan di `RENCANA.md` dan rumus laporan akuntansi berbasis kas terealisasi.

---

## 7. FITUR YANG BELUM TERSEDIA ATAU BARU SEBAGIAN

| No | Fitur | Kategori | Dampak Terhadap Pengguna & Alur |
|---|---|---|---|
| 1 | **Penyampaian Kredensial Otomatis** | Baru Sebagian | Admin harus mencatat manual password sementara dari flash message lalu mengirimkannya ke penghuni via WhatsApp manual. Jika flash terlewat, admin harus me-reset password secara manual. |
| 2 | **Pelacakan Status Pengajuan oleh Calon** | Belum Ada | Calon penghuni tidak tahu apakah pengajuannya sudah dibaca, disetujui, atau ditolak, kecuali admin menghubungi secara manual. |
| 3 | **Filter & Pencarian Kamar Publik** | Belum Ada | Pengunjung harus menggulir seluruh daftar kamar jika jumlah kamar banyak. |
| 4 | **Tombol WhatsApp di Halaman Publik** | Baru Sebagian | Calon penghuni yang ingin bertanya sebelum mengajukan sewa tidak memiliki tombol cepat untuk menghubungi admin. |
| 5 | **Template Pesan WhatsApp (Click-to-Chat Pre-fill)** | Belum Ada | Tombol WA penghuni membuka ruang chat kosong tanpa konteks (misal: "Halo Admin, saya penghuni kamar X ingin konfirmasi..."). |
| 6 | **Ekspor PDF Server-Side Langsung** | Baru Sebagian | Pemilik hanya bisa mencetak atau menyimpan PDF melalui dialog print browser bawaan (`window.print()`). |
| 7 | **Halaman / Tab Riwayat Sewa Lampau Penghuni** | Belum Ada | Penghuni yang kontraknya telah selesai tidak dapat melihat arsip pembayaran masa lalunya di dashboard. |

---

## 8. DAFTAR FILE/HALAMAN YANG PERLU DIBERSIHKAN (TIDAK DIGUNAKAN / DUPLIKAT)

Dari audit direktori view dan route, ditemukan beberapa file sisa scaffolding Laravel Breeze yang tidak lagi digunakan oleh aplikasi utama:

1. **`resources/views/dashboard.blade.php`** (Breeze Tailwind)  
   *Kondisi:* Route `/dashboard` mengarah ke `DashboardController@index`, yang merender `dashboard-admin.blade.php`, `dashboard-pemilik.blade.php`, atau `dashboard-penghuni.blade.php`. File `dashboard.blade.php` adalah sisa bawaan Breeze yang tidak pernah dirender.
2. **`resources/views/welcome.blade.php`** (Breeze Default)  
   *Kondisi:* Route `/` mengarah ke `PublicController@kamar` (`public/kamar.blade.php`). File `welcome.blade.php` tidak terhubung ke route mana pun.
3. **`resources/views/layouts/app.blade.php` & `navigation.blade.php`** (Breeze Tailwind)  
   *Kondisi:* Seluruh halaman aplikasi telah dimigrasikan ke `layouts/main.blade.php` dan `layouts/public.blade.php` berbasis Bootstrap 5. Layout Tailwind ini adalah file yatim (*orphaned files*).
4. **`resources/views/auth/register.blade.php`**  
   *Kondisi:* Registrasi mandiri telah sengaja ditutup di `routes/auth.php` karena akun dibuat otomatis oleh admin.

---

## 9. CHECKLIST VERIFIKASI BROWSER (PENGUJIAN TAMPILAN AKTUAL)

Jalankan server lokal (`php artisan serve`) dan periksa hal-hal visual berikut di peramban (Chrome / Edge / Firefox):

- [ ] **B-01 (Katalog Publik):** Buka `http://127.0.0.1:8000/` — pastikan tata letak kartu kamar rapi, ilustrasi kamar muncul, dan badge harga merah bata tampil proporsional di layar desktop dan mobile.
- [ ] **B-02 (Form Pengajuan):** Buka form pengajuan, ganti pilihan kamar di dropdown — pastikan box pratinjau kamar di sebelah kanan berubah secara dinamis melalui JavaScript.
- [ ] **B-03 (Petunjuk Transfer Sewa):** Login sebagai Penghuni, buka `/portal/pembayaran/create` — klik tombol collapse *"Petunjuk Transfer"* — pastikan panel terbuka dan menutup mulus tanpa error konsol JS.
- [ ] **B-04 (Petunjuk Transfer Listrik):** Di dashboard penghuni, klik *"Instruksi Transfer Listrik"* di atas tabel tagihan — pastikan accordion membuka data bank.
- [ ] **B-05 (Tombol WhatsApp):** Klik tombol *"Hubungi Admin"* di navbar penghuni — pastikan membuka tab baru ke `https://wa.me/...` dengan format nomor yang benar.
- [ ] **B-06 (Grafik Pemilik):** Login sebagai Pemilik di `/dashboard` — pastikan Chart.js bar chart keuangan dan doughnut chart okupansi ter-render sempurna (tidak blank/rusak).
- [ ] **B-07 (Cetak Laporan):** Di menu Laporan Pemilik, klik tombol *"Cetak Laporan"* — periksa pratinjau cetak browser: pastikan navbar, tombol filter, dan tombol cetak tersembunyi (`no-print`), serta kop surat dan tanda tangan muncul di halaman kertas.
- [ ] **B-08 (Wajib Ganti Password):** Buka akun admin/penghuni yang baru di-ACC — coba akses route lain — pastikan selalu dialihkan ke `/ganti-password` sampai password berhasil diubah.

---

## 10. REKOMENDASI TINDAKAN

### A. Tidak Perlu Diubah (Sudah Sangat Baik & Solid)
1. **Arsitektur Autentikasi & Otorisasi:** Pemisahan 3 role (`admin`, `pemilik`, `penghuni`), middleware `role`, serta isolasi berkas privat di `BerkasController` sudah teruji kuat dan lulus security matrix test.
2. **Logika Transaksi ACC Pengajuan:** Penggunaan `DB::transaction()` dan `lockForUpdate()` sudah sangat aman dari race condition dan sewa ganda.
3. **Rumus Keuangan Laba-Rugi:** Logika akuntansi kas terealisasi di `PemilikController` sudah konsisten antara dashboard dan laporan.
4. **Validasi FormRequest:** Seluruh input form utama memiliki FormRequest terisolasi dengan pesan bahasa Indonesia yang rapi.

### B. Perlu Perbaikan (Minor Fixes Sebelum Redesain)
1. **Pengisian Konfigurasi Pembayaran di `.env`:** Variabel `BANK_NAME`, `BANK_ACCOUNT_NUMBER`, `BANK_ACCOUNT_HOLDER`, dan `ADMIN_WHATSAPP` harus diisi agar petunjuk transfer dan tombol WA tidak menampilkan fallback kosong.
2. **Pembersihan File Blade Yatim (Orphaned Views):** Hapus atau arsipkan `welcome.blade.php`, `dashboard.blade.php`, serta layout breeze tailwind yang tidak digunakan agar proyek bersih sebelum redesain tampilan.
3. **Penyempurnaan Tautan WhatsApp:** Tambahkan nomor dan tautan WhatsApp pada halaman publik/katalog agar calon penghuni dapat langsung bertanya sebelum mengirim pengajuan.

### C. Layak Ditambahkan (Peningkatan Fungsional Bertahap)
1. **Fitur "Hubungi Calon via WhatsApp" di Admin:** Tambahkan tombol `wa.me/{no_hp_calon}?text=Halo...` pada tabel Pengajuan Sewa di dashboard Admin, sehingga Admin cukup sekali klik untuk mengirim konfirmasi dan kredensial login ke calon penghuni.
2. **Pre-filled Pesan WhatsApp:** Tambahkan pesan otomatis pada tombol WA penghuni (contoh: *"Halo Admin, saya [Nama] dari Kamar [Nomor] ingin bertanya..."*).
3. **Filter Pencarian Kamar Publik:** Tambahkan input pencarian sederhana dan filter tipe kamar pada halaman katalog publik.

### D. Belum Perlu Ditambahkan (Tunda ke Rilis Mendatang)
1. **Integrasi Payment Gateway Otomatis (Midtrans/Xendit):** Tetap gunakan transfer manual karena alur verifikasi manual admin sudah teruji dan sesuai skala kos-kosan.
2. **Integrasi Email SMTP Pihak Ketiga:** Tidak mendesak jika alur komunikasi WhatsApp direct-link sudah diterapkan.
3. **Library PDF Generator Server-Side (DomPDF):** Fitur cetak browser (`window.print()` + Save as PDF) saat ini sudah rapi dan memadai tanpa membebani memori server PHP.

---
*Laporan ini disimpan di workspace sebagai referensi inventaris resmi sebelum langkah penambahan fitur atau redesain tampilan PapiKost.*
