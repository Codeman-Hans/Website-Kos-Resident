# TAHAP 6 — PERENCANAAN FITUR PELACAKAN STATUS PENGAJUAN SEWA (REVISI KEAMANAN TINGKAT TINGGI)

**Proyek:** `C:\xampp\htdocs\db_sewakos`
**Dokumen Acuan Utama:** `RENCANA.md`
**Dokumen Pendukung:** `AUDIT_INVENTARIS_FITUR.md`, `TAHAP-5-RENCANA.md`, `TAHAP-5-IMPLEMENTASI.md`, `TAHAP-5-AUDIT-AKHIR.md`
**Checkpoint Acuan:** `f336370` — *Tahap 5: Halaman Detail Kamar*
**Branch:** `master`
**Status Revisi:** **PENYEMPURNAAN AKHIR (FINAL REFINED)**
**Sifat Dokumen:** **READ-ONLY AUDIT & PLANNING** (Tanpa modifikasi kode produksi, database MySQL, migration, file `.env`, atau Git commit)

---

## 1. Kondisi Aplikasi Saat Ini

1. **Status Repositori:**
   - Git Branch: `master`
   - HEAD Commit: `f336370` (*Tahap 5: Halaman Detail Kamar*)
   - Working Tree: Bersih (*clean*), hanya terdapat file dokumen perencanaan.
2. **Kesiapan Fitur Pengajuan Publik:**
   - Calon penghuni dapat melihat katalog kamar (`/`), rincian kamar (`/detail-kamar/{kamar}`), dan mengisi formulir pengajuan sewa (`/ajukan-sewa`).
   - Formulir meminta data calon: nama lengkap, nomor HP/WhatsApp, email (opsional), rencana tanggal masuk (opsional), dan keterangan tambahan (opsional).
   - Pengiriman form diverifikasi oleh `PengajuanPublicRequest` dan dilindungi rate limiting `throttle:10,1`.
   - Kamar diverifikasi ketersediaannya secara mutlak di database (`status_kamar === 'tersedia'`).
3. **Celah Keamanan & Desain Awal yang Diperbaiki:**
   - **Celah Entropi:** Kode pendek 8 karakter tidak boleh menjadi satu-satunya pembuktian otorisasi karena ruang pencariannya relatif kecil untuk sistem yang dapat diakses publik tanpa login.
   - **Celah Penyimpanan Plaintext:** Menyimpan token asli di database berisiko tinggi jika terjadi kebocoran basis data (*SQL dump leak*).
   - **Celah Kebocoran URL:** Mengirim token melalui HTTP GET query parameter (`?kode=...`) menyebabkan token tercatat pada riwayat peramban (*browser history*), header `Referer`, dan *access log* server/proxy.
   - **Celah Log Internal:** Token tidak boleh tercatat dalam *log* aplikasi (`storage/logs/laravel.log`).
   - **Celah Pencarian Berbasis No HP:** Mengizinkan pelacakan hanya dengan nomor HP sangat berbahaya terhadap *enumeration attack* dan kebocoran privasi calon penghuni.
   - **Celah Session / Old Input:** Jika pencarian gagal, token tidak boleh disimpan kembali ke session flash `_old_input` atau dirender ulang ke atribut `value` input HTML.

---

## 2. Kesesuaian dengan RENCANA.md & Batasan Kompatibilitas

Fitur pelacakan status pengajuan sewa ini dirancang secara ketat agar **TIDAK MENGUBAH MAUPUN MENGGANGGU**:
1. **Alur ACC Admin:** Persetujuan tetap dilakukan secara atomik melalui database transaction pada `PengajuanController@acc` (membuat User role penghuni, data Penghuni, kontrak Sewa aktif, dan mengubah status Kamar menjadi `terisi`).
2. **Alur Penolakan Admin:** Penolakan tetap dilakukan via `PengajuanController@tolak` (status menjadi `ditolak`, kamar tetap `tersedia`).
3. **Sistem Role & Autentikasi:** Tetap menggunakan 3 role (`pemilik`, `admin`, `penghuni`), middleware `role`, serta mekanisme `force_change_password`.
4. **Fitur WhatsApp Assisted & Reset Password Penghuni (Tahap 3):** Tautan WhatsApp di admin dan fitur reset kredensial penghuni tetap aman dan tidak disentuh.
5. **Fitur Pencarian, Filter, & Detail Kamar (Tahap 4–5):** Rute publik katalog (`public.kamar`) dan detail kamar (`public.kamar.detail`) tetap utuh.

---

## 3. Diagram Alur Pengajuan & Pelacakan Status Terpadu

### A. Alur Pengiriman Pengajuan & Penerbitan Token (Sekali Tampil)
```mermaid
sequenceDiagram
    autonumber
    actor C as Calon Penghuni
    participant B as Browser
    participant S as Server (PublicController)
    participant D as Database (MySQL)

    C->>B: Isi form pengajuan di /ajukan-sewa
    B->>S: POST /ajukan-sewa (Data Pemohon + CSRF)
    Note over S: Validasi request & verifikasi status kamar == 'tersedia'
    Note over S: Generate Token 128-bit CSPRNG via random_bytes(16)
    Note over S: Normalisasi Token & Hitung SHA-256 Hash
    S->>D: INSERT INTO pengajuan (data pemohon, status='menunggu', kode_pengajuan_hash=HASH)
    Note over S: Simpan Token Asli ke Session Flash 'kode_pelacakan_baru' (1x pakai)
    S-->>B: Redirect ke /ajukan-sewa/sukses (Session Flash)
    B-->>C: Tampilkan Layar Sukses + Token Asli + Tombol Salin
    Note over C: Calon Penghuni mencatat/menyalin token untuk pelacakan mandiri
```

### B. Alur Pelacakan Status Pengajuan Tanpa Login & Proteksi Old Input
```mermaid
sequenceDiagram
    autonumber
    actor C as Calon Penghuni
    participant B as Browser
    participant S as Server (PublicController)
    participant D as Database (MySQL)

    C->>B: Akses form di /lacak-pengajuan
    B->>S: GET /lacak-pengajuan
    S-->>B: Render form input token kosong (CSRF + throttle)
    C->>B: Masukkan token & Submit
    B->>S: POST /lacak-pengajuan (kode_pelacakan di Request Body)
    Note over S: Rate Limiting throttle:15,1 per IP
    Note over S: Normalisasi input (trim, uppercase, buang pemisah)
    Note over S: Hitung SHA-256 hash dari input pengguna
    S->>D: SELECT * FROM pengajuan WHERE kode_pengajuan_hash = HASH LIMIT 1
    alt Token Cocok (Record Ditemukan)
        D-->>S: Data Pengajuan & Relasi Kamar
        Note over S: Sanitasi & Masking Data Pribadi (Privasi Terjamin)
        S-->>B: Render Hasil Pelacakan (Status, Kamar, Tanggal)
    else Token Tidak Cocok / Tidak Ditemukan
        D-->>S: Record NULL
        Note over S: Tolak tanpa withInput() (Form harus kosong kembali)
        S-->>B: Redirect back()->withErrors(...) tanpa old input
        B-->>C: Render Pesan Error Generik + Form Bersih/Kosong
    end
```

---

## 4. Struktur Data dan Status Aktual

### A. Tabel `pengajuan` Saat Ini
Skema awal (`database/migrations/2025_01_01_000003_create_pengajuan_table.php`):
- `id`: `bigint unsigned`, auto-increment, primary key
- `kamar_id`: `foreignId` constrained ke tabel `kamar`
- `nama_calon`: `varchar(255)`
- `no_hp`: `varchar(255)`
- `email`: `varchar(255)`, nullable
- `keterangan`: `text`, nullable
- `tanggal_pengajuan`: `date`
- `rencana_masuk`: `date`, nullable
- `status_pengajuan`: `enum('menunggu', 'disetujui', 'ditolak')`, default `'menunggu'`
- `diproses_oleh`: `foreignId`, nullable, constrained ke `users`
- `diproses_at`: `timestamp`, nullable
- `timestamps`: `created_at`, `updated_at`

### B. Status Pengajuan Aktual di Database
1. `'menunggu'`: Pengajuan baru masuk, belum diproses admin.
2. `'disetujui'`: Telah disetujui admin melalui tombol ACC (akun penghuni, NIK placeholder, sewa aktif, dan kamar terisi telah dibuat).
3. `'ditolak'`: Telah ditolak admin melalui tombol Tolak (kamar tetap berstatus tersedia).

---

## 5. Arsitektur Kriptografis Token Pelacakan

### A. Pembangkitan Token Kriptografis (Minimal 128 Bit Entropi)
- **CSPRNG (Cryptographically Secure Pseudo-Random Number Generator):** Menggunakan fungsi native PHP `random_bytes(16)` yang menghasilkan 16 byte = **128 bit entropi murni**.
- **Format Representasi:**
  - Token disajikan kepada calon penghuni dalam format alfanumerik kapital berawalan `PENG-` dengan pemisah (*chunking*) tanda hubung agar mudah dibaca dan diketik ulang oleh manusia.
  - Representasi heksadesimal 16 byte menghasilkan 32 karakter hex:
    ```
    Format mentah: PENG-XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX (32 hex chars)
    Format bersahabat: PENG-A1B2C3D4-E5F67890-11223344-55667788
    ```
  - **Kekuatan Kriptografis:** Total ruang kunci $2^{128} \approx 3,4 \times 10^{38}$ kombinasi unik. **Token dengan entropi kriptografis minimal 128 bit membuat serangan brute force tidak praktis, terutama jika disertai rate limiting yang benar.**

### B. Mengapa Menggunakan SHA-256 untuk Hashing Token?
Terdapat perbedaan arsitektur mendasar antara hashing password pengguna dengan hashing token berentropi tinggi:
1. **Password Manusia (Low Entropy):** Manusia memilih password pendek/berpola (misal: `kucing123`). Password semacam ini membutuhkan algoritma yang sengaja dibuat lambat (*slow hashing* dengan work factor seperti bcrypt atau Argon2id) untuk memperlambat serangan *dictionary attack* dan *offline cracking*.
2. **Token Mesin 128-bit (High Entropy):** Token yang dihasilkan dari `random_bytes(16)` memiliki entropi penuh $2^{128}$. Kamus kata (*dictionary*) atau tabel pelangi (*rainbow table*) tidak praktis untuk ruang kunci sebesar ini.
3. **Keunggulan SHA-256 pada Token Entropi Tinggi:**
   - **Deterministik & Satu Arah:** Input yang sama selalu menghasilkan output 64 karakter heksadesimal yang sama, namun hash tidak dapat dikembalikan ke token asli.
   - **Pencarian Efisien di Database ($O(\log n)$):** Nilai hash SHA-256 memiliki panjang tepat 64 karakter (`CHAR(64)`), sehingga dapat diindeks dengan *B-tree unique index* pada MySQL/SQLite untuk pencarian data yang efisien dengan kompleksitas $O(\log n)$ tanpa membebani CPU server.
   - **Perlindungan Terhadap Kebocoran Database:** Jika database diekspor atau bocor (*data dump leak*), penyerang hanya melihat nilai hash SHA-256 dan **tidak dapat** merekonstruksi token asli pemohon.

### C. Normalisasi Token Sebelum Hashing
Sebelum dihitung hash-nya, string token yang dimasukkan oleh pengguna wajib dinormalisasi secara konsisten:
```php
// 1. Trim spasi kiri & kanan
$clean = trim($inputToken);

// 2. Ubah ke huruf kapital
$clean = strtoupper($clean);

// 3. Hilangkan prefix 'PENG-' jika ada, dan hilangkan tanda hubung / spasi
$clean = str_replace(['PENG-', 'PENG', '-', ' '], '', $clean);

// 4. Hitung hash SHA-256 dari string heksadesimal bersih
$hash = hash('sha256', $clean);
```
Dengan normalisasi ini, pengguna yang mengetikkan `PENG-A1B2-C3D4...`, `a1b2c3d4...`, atau `a1b2-c3d4...` akan menghasilkan nilai hash yang identik dan valid.

---

## 6. Mekanisme Penyimpanan & Verifikasi Token

1. **Prinsip Zero-Plaintext Storage:**
   - Database **TIDAK PERNAH** menyimpan token asli.
   - Kolom yang ditambahkan ke tabel `pengajuan` adalah:
     ```sql
     kode_pengajuan_hash CHAR(64) NULL UNIQUE
     ```
   - Rekomendasi indeks: Tetap menggunakan **unique index** pada kolom `kode_pengajuan_hash` untuk memastikan integritas data dan pencarian terindeks $O(\log n)$.
2. **Penyimpanan Saat Pengajuan Baru:**
   - Generate token 128-bit (`$tokenAsli`).
   - Normalisasi dan hitung `$hash = hash('sha256', $tokenBersih)`.
   - Simpan `$hash` ke kolom `kode_pengajuan_hash`.
3. **Pencarian & Verifikasi:**
   - Pengguna memasukkan token pada formulir `POST /lacak-pengajuan`.
   - Controller menormalisasi input pengguna dan menghitung hash SHA-256.
   - Controller melakukan query:
     ```php
     $pengajuan = Pengajuan::with('kamar')
         ->where('kode_pengajuan_hash', $hash)
         ->first();
     ```
   - Jika ditemukan, data pengajuan disajikan. Jika tidak ditemukan, tampilkan pesan generik dan kosongkan formulir kembali.

---

## 7. Kebijakan Pemberian & Siklus Hidup Token (Delivery & Lifecycle)

1. **Pemberian Sekali Saja (*One-Time Presentation*):**
   - Segera setelah formulir pengajuan dikirim (`kirimPengajuan`), token asli disimpan sementara ke dalam session flash Laravel: `session()->flash('kode_pelacakan_baru', $tokenAsli)`.
   - Pemohon diarahkan ke halaman konfirmasi sukses (`/ajukan-sewa/sukses`) yang menampilkan kartu instruksi penting berisi token asli.
   - Disediakan tombol **"Salin Kode Pelacakan"** (*Copy to Clipboard*) dengan indikator visual interaktif.
2. **Peringatan Resmi Kepada Calon Penghuni:**
   - Pada halaman konfirmasi dicantumkan pesan edukasi:
     > *"⚠️ SIMPAN KODE INI DENGAN BAIK. Demi keamanan dan privasi Anda, kode ini hanya ditampilkan satu kali dan tidak disimpan dalam bentuk teks biasa di sistem kami. Anda membutuhkan kode ini untuk memeriksa status pengajuan sewa Anda."*
3. **Larangan Pencatatan ke Log (*Zero Logging Policy*):**
   - Token asli **DILARANG KERAS** ditulis ke dalam file log aplikasi (`Log::info()`, `Log::debug()`, atau context exception).
   - Penggunaan *debug dumps* (`dd()`, `dump()`) pada token dilarang dalam kode produksi.
4. **Larangan Penyertaan Token pada URL:**
   - Token **TIDAK BOLEH** dikirim atau ditaruh sebagai query parameter pada URL (seperti `?kode=...` atau `/lacak/PENG-...`).
   - Hal ini mencegah token bocor melalui:
     - Riwayat peramban (*browser history*).
     - Header HTTP `Referer` saat berpindah halaman.
     - *Access logs* server Nginx/Apache/Proxy.
     - Tangkapan layar (*screenshot*) URL browser.
5. **Kebijakan Token Hilang (*Lost Token Policy*):**
   - Jika calon penghuni kehilangan token pelacakannya, sistem **TIDAK MENYEDIAKAN** fitur pencarian alternatif hanya berdasarkan nomor HP atau email (karena nomor HP bukan data rahasia dan rentan disalahgunakan).
   - Calon penghuni diarahkan untuk menghubungi Admin secara langsung melalui nomor resmi WhatsApp pengelola kos untuk dilakukan verifikasi identitas secara manual oleh petugas manusia.

---

## 8. Desain Rute & Arsitektur HTTP Pelacakan

Dua rute publik khusus didaftarkan pada `routes/web.php`:

```php
// ====== Pelacakan Status Pengajuan Sewa (Publik / Tanpa Login) ======
Route::get('/lacak-pengajuan', [PublicController::class, 'formLacakPengajuan'])
    ->name('public.pengajuan.lacak-form');

Route::post('/lacak-pengajuan', [PublicController::class, 'prosesLacakPengajuan'])
    ->middleware('throttle:15,1') // Proteksi brute force: maksimal 15 pencarian per menit per IP
    ->name('public.pengajuan.lacak-proses');
```

### Aturan Keamanan HTTP & Penanganan Kesalahan (Anti-Old Input Leak):
1. **Pencarian Wajib Menggunakan Method `POST`:**
   - Parameter kode pelacakan dikirimkan di dalam *HTTP Request Body*, bukan *Query String* URL.
   - Wajib dilindungi token CSRF Laravel (`@csrf`).
2. **Rate Limiting Ketat:**
   - Rute `POST` dilindungi pembatasan frekuensi `throttle:15,1` per alamat IP. Bersama dengan entropi 128 bit, pembatasan ini membuat serangan brute force tidak praktis.
3. **Pembersihan Formulir Saat Terjadi Kesalahan (NO OLD INPUT):**
   - Ketika kode tidak ditemukan atau format tidak valid, controller **DILARANG** memanggil `withInput()`:
     ```php
     // Benar: Tanpa withInput()
     return back()->withErrors([
         'kode_pelacakan' => 'Kode pengajuan tidak ditemukan atau format tidak valid. Silakan periksa kembali kode Anda.',
     ]);

     // SALAH & DILARANG KERAS:
     // return back()->withInput()->withErrors(...); // Mengakibatkan token bocor ke session!
     ```
   - Pada Blade view `public/lacak-pengajuan.blade.php`, atribut `value` input teks kode pelacakan **DILARANG MENGGUNAKAN** `value="{{ old('kode_pelacakan') }}"`.
   - Nilai input harus selalu kosong kembali (`value=""` atau tanpa atribut value), sehingga setelah kegagalan pencarian, formulir kembali bersih tanpa meninggalkan jejak kode yang salah di sesi browser.
4. **Validasi Input & Pesan Error Generik:**
   - Pesan kesalahan selalu bersifat generik:
     > *"Kode pengajuan tidak ditemukan atau format tidak valid. Silakan periksa kembali kode Anda atau hubungi pengelola kos."*
   - Tidak ada perbedaan waktu respons (*timing attack mitigation*) atau pesan error yang membedakan antara "format salah" dan "kode tidak terdaftar".

---

## 9. Penanganan Data Pengajuan Lama (*Legacy Submissions*)

1. **Status Nilai Kolom Data Lama:**
   - Kolom `kode_pengajuan_hash` didefinisikan bersifat **`nullable()`**.
   - Seluruh data pengajuan yang telah ada sebelum fitur ini diimplementasikan akan bernilai `NULL` pada kolom tersebut.
2. **Integritas Alur Admin:**
   - Pengajuan lama yang bernilai `NULL` tetap dapat dibuka, dilihat, disetujui (ACC), atau ditolak oleh Admin secara normal tanpa kendala atau error.
3. **Larangan Rekayasa Token Lama:**
   - Sistem **TIDAK MENGARANG** atau mengisikan token fiktif ke data lama secara otomatis tanpa verifikasi pemilik pengajuan.
   - Jika seseorang mencoba mencari data lama menggunakan input kosong atau null, query database `where('kode_pengajuan_hash', $hash)` tidak akan pernah mencocokkan baris yang bernilai `NULL` (karena `$hash` adalah string 64-karakter SHA-256 yang valid).

---

## 10. Rancangan Keamanan & Perlindungan Privasi Maksimal

### A. Informasi yang DILARANG Ditampilkan pada Halaman Publik:
1. **Password / Kredensial Akun:** Walaupun status pengajuan telah `disetujui` dan akun penghuni otomatis dibuat oleh sistem, password acak sementara **TIDAK BOLEH** ditampilkan pada halaman pelacakan ini. Penyerahan kredensial portal penghuni tetap menjadi wewenang admin via saluran privat WhatsApp resmi.
2. **Nomor HP Lengkap:** Disamarkan (misal: `0812****7890`) atau tidak ditampilkan.
3. **Alamat Email Lengkap:** Disamarkan (misal: `a***@gmail.com`) atau tidak ditampilkan.
4. **Nama Lengkap Pemohon:** Disamarkan (misal: `Ahmad Fauzi` menjadi `Ah*** F****`) untuk mencegah *social engineering*.
5. **Identitas Admin Pemroses:** Kolom `diproses_oleh` tidak pernah dikirim ke view atau ditampilkan.
6. **Catatan Internal Admin / Keuangan:** Tidak ada catatan internal pengelola kos yang dipublikasikan.

### B. Informasi yang DITAMPILKAN kepada Pemohon:
1. **Format Identitas:** Label referensi pencarian (misal: `PENG-A1B2...`).
2. **Tanggal Diajukan:** Tanggal pembuatan pengajuan (format lokal: `d F Y`).
3. **Rincian Kamar:** Nomor kamar, tipe kamar, dan tarif sewa bulanan.
4. **Rencana Masuk:** Tanggal rencana masuk hunian (jika ada).
5. **Status Terkini & Petunjuk Langkah Selanjutnya:**
   - **Status `menunggu`:**
     - Badge Kuning/Oranye: `🟡 Menunggu Peninjauan Admin`
     - Keterangan: *"Pengajuan sewa Anda telah kami terima dan saat ini sedang menunggu antrean peninjauan oleh pengelola kos."*
   - **Status `disetujui`:**
     - Badge Hijau: `🟢 Pengajuan Disetujui`
     - Keterangan: *"Selamat! Pengajuan sewa Anda telah disetujui. Pengelola kos telah menyiapkan kamar Anda dan akan segera menghubungi nomor WhatsApp Anda untuk konfirmasi jadwal serah terima kunci serta aktivasi akun portal penghuni."*
     - Tombol Hubungi Pengelola via WhatsApp.
   - **Status `ditolak`:**
     - Badge Merah/Abu-abu: `⚪ Pengajuan Tidak Dapat Diterima`
     - Keterangan: *"Mohon maaf, pengajuan sewa Anda saat ini belum dapat disetujui oleh pengelola kos. Anda dapat melihat dan memilih ketersediaan kamar lainnya di katalog kami."*
     - Tombol Kembali ke Katalog Kamar.

---

## 11. Rancangan Antarmuka Pengguna & Responsivitas

1. **Konsistensi Desain Visual:**
   - Mengikuti tema sistem kos: palet merah bata (`--primary-bata`: `#B85042`), latar belakang krem (`--bg-krem`: `#FBF9F5`), kartu putih bersih, dan border krem halus (`--border-krem`: `#EAE5DC`).
   - Memperluas layout publik utama: `@extends('layouts.public')`.
   - Menggunakan Bootstrap 5.3.3 tanpa pustaka frontend eksternal baru.
2. **Halaman Formulir Pelacakan (`public/lacak-pengajuan.blade.php`):**
   - Header jelas: ikon pelacakan 🔍, judul ramah pengguna, dan breadcrumb.
   - Kotak pencarian kartu berpusat (*centered card*) dengan input teks berukuran besar (*form-control-lg*), monospace font untuk input kode, autocomplete dimatikan (`autocomplete="off"`), dan tombol "Periksa Status".
   - **Formulir Bersih:** Input teks kode pelacakan tidak mengikat old input (`value=""`).
   - Seksi "Belum Punya Kode?": Panduan singkat cara mengajukan sewa kamar untuk mendapatkan kode pelacakan.
3. **Tampilan Hasil Pelacakan:**
   - Muncul di halaman yang sama di bawah form atau pada card hasil yang bersih.
   - Komponen linimasa status visual (*step tracker*):
     - Step 1: *Formulir Terkirim* (Centang hijau)
     - Step 2: *Verifikasi Pengelola* (Sedang diproses / Selesai)
     - Step 3: *Hasil Keputusan* (Menunggu / Disetujui / Ditolak)
4. **Responsivitas Ponsel:**
   - Seluruh elemen disesuaikan untuk layar smartphone ($\ge 320\text{px}$), tombol aksi memenuhi lebar container (*w-100* pada mobile), serta tata letak tabel yang responsif (*table-responsive*).

---

## 12. Kebutuhan Migration (Rencana untuk Tahap Implementasi Nanti)

Migration baru akan dibuat pada tahap implementasi (tidak dibuat sekarang):
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            // Kolom hash token SHA-256 (64 karakter heksadesimal) dengan unique index
            $table->char('kode_pengajuan_hash', 64)
                  ->nullable()
                  ->unique()
                  ->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropUnique(['kode_pengajuan_hash']);
            $table->dropColumn('kode_pengajuan_hash');
        });
    }
};
```

---

## 13. Rencana Feature Test Komprehensif (15 Skenario Pengujian)

File uji yang akan dibuat pada `tests/Feature/Public/PublicLacakPengajuanTest.php`:

1. `test_token_pelacakan_memiliki_entropi_kriptografis_minimal_128_bit`: Memastikan token yang digenerate memiliki panjang acak dan format yang sesuai standar CSPRNG.
2. `test_token_asli_tidak_pernah_disimpan_dalam_database_hanya_hash_sha256`: Memverifikasi database hanya menyimpan string 64-karakter hash, dan token mentah tidak ditemukan pada baris database mana pun.
3. `test_halaman_formulir_lacak_pengajuan_dapat_diakses_publik_via_get`: Route `GET /lacak-pengajuan` menghasilkan HTTP 200.
4. `test_pelacakan_berhasil_via_post_dengan_token_valid_untuk_status_menunggu`: Memastikan input kode via `POST` menampilkan data kamar dan status "Menunggu Peninjauan".
5. `test_pelacakan_berhasil_via_post_dengan_token_valid_untuk_status_disetujui`: Memastikan status "Disetujui" tampil benar tanpa membocorkan password akun penghuni.
6. `test_pelacakan_berhasil_via_post_dengan_token_valid_untuk_status_ditolak`: Memastikan status "Ditolak" tampil dengan sopan tanpa membocorkan catatan internal admin.
7. `test_normalisasi_token_bekerja_dengan_berbagai_variasi_input`: Memastikan token tetap cocok meskipun pengguna mengetik huruf kecil, tanpa tanda hubung, atau tanpa prefix `PENG-`.
8. `test_kode_salah_atau_tidak_terdaftar_menghasilkan_pesan_error_generik`: Menolak kode acak salah dengan pesan aman tanpa mengekspos error database.
9. `test_token_tidak_tersimpan_di_old_input_atau_session_flash_saat_pencarian_gagal`: Memastikan session `_old_input` tidak menyimpan token pencarian saat terjadi kesalahan, dan formulir kembali kosong.
10. `test_token_tidak_dapat_dikirimkan_melalui_query_string_get_untuk_mencegah_kebocoran_url`: Mengakses endpoint dengan GET tidak memproses pelacakan token.
11. `test_halaman_pelacakan_tidak_membocorkan_data_pribadi_kredensial_dan_admin`: Memastikan password, email/nomor HP utuh, dan identitas admin tidak muncul dalam HTML.
12. `test_rate_limiting_bekerja_pada_route_post_lacak_pengajuan`: Menguji pembatasan frekuensi `throttle:15,1` menghasilkan respons HTTP 429.
13. `test_pengajuan_lama_tanpa_token_tidak_menyebabkan_error_sistem`: Memastikan record lama dengan `kode_pengajuan_hash = null` tidak menyebabkan crash saat dicari atau diproses admin.
14. `test_alur_acc_dan_penolakan_admin_tetap_berfungsi_normal`: Menjamin alur ACC transaksi atomik dan penolakan admin tidak mengalami regresi.
15. `test_halaman_sukses_pengajuan_menampilkan_token_asli_dan_tombol_salin_satu_kali`: Memastikan session flash menyajikan token sekali pakai pada layar sukses pendaftaran.

---

## 14. Skenario Pengujian Manual (Browser & UI)

1. **Pengiriman Pengajuan:**
   - Akses `/ajukan-sewa`, pilih kamar tersedia, isi data valid, klik "Kirim Pengajuan Sewa".
   - Pastikan layar sukses muncul dengan kartu token pelacakan berformat `PENG-...`.
   - Klik tombol "Salin Kode" dan pastikan indikator penyalinan berhasil muncul.
2. **Navigasi Navbar:**
   - Klik menu "Lacak Pengajuan" di navbar atas. Pastikan URL terbuka adalah `http://localhost:8000/lacak-pengajuan`.
3. **Pencarian Kode Valid:**
   - Tempelkan kode yang telah disalin ke input pencarian, klik "Periksa Status".
   - Verifikasi bahwa nomor kamar, tipe, tarif sewa, tanggal pengajuan, dan status `Menunggu Peninjauan` ditampilkan dengan benar.
4. **Verifikasi Privasi:**
   - Periksa bahwa nomor telepon disamarkan dan tidak ada informasi akun/password yang muncul.
5. **Simulasi ACC Admin:**
   - Buka sesi browser lain, login sebagai Admin, buka `/pengajuan`, klik tombol **ACC**.
   - Kembali ke tab pelacakan pemohon, refresh/submit ulang kode.
   - Pastikan status otomatis berubah menjadi `🟢 Pengajuan Disetujui` beserta panduan WhatsApp.
6. **Uji Kode Salah & Form Kosong Kembali:**
   - Masukkan kode fiktif `PENG-9999-0000-1111-2222`.
   - Klik "Periksa Status".
   - Pastikan muncul pesan ramah bahwa kode tidak ditemukan.
   - **Pastikan input teks kembali kosong secara otomatis (tidak menyimpan kode salah).**
7. **Uji Responsivitas:**
   - Buka mode responsive DevTools pada resolusi 375px (smartphone). Pastikan semua tombol, badge, dan teks tertata rapi tanpa horizontal scroll.

---

## 15. Tahapan Implementasi Terarah (Setelah Persetujuan)

Setelah rencana revisi ini disetujui, urutan pengerjaan implementasi adalah sebagai berikut:
1. **Langkah 1: Migrasi Database Terarah**
   Buat dan jalankan migration `add_kode_pengajuan_hash_to_pengajuan_table` (`char(64)`, `nullable`, `unique`).
2. **Langkah 2: Pembaruan Model `Pengajuan`**
   Tambahkan `kode_pengajuan_hash` pada `$fillable`, dan buat helper statis generator token 128-bit serta method normalisasi/hashing.
3. **Langkah 3: Pembaruan `PublicController`**
   - Update `kirimPengajuan`: generate token, hitung hash, simpan hash ke DB, kirim token asli ke session flash.
   - Buat method `formLacakPengajuan` (`GET`).
   - Buat method `prosesLacakPengajuan` (`POST` dengan validasi, normalisasi, sanitasi data, serta penolakan tanpa `withInput()`).
4. **Langkah 4: Pembuatan Tampilan Blade**
   - Buat `resources/views/public/lacak-pengajuan.blade.php` (tanpa old input binding pada field token).
   - Update `resources/views/public/pengajuan.blade.php` (tampilan konfirmasi kode sukses kirim).
   - Update `resources/views/layouts/public.blade.php` (tambahkan menu "Lacak Pengajuan" di navbar).
5. **Langkah 5: Pendaftaran Rute di `routes/web.php`**
   Daftarkan rute `GET` dan `POST` dengan middleware throttle & CSRF.
6. **Langkah 6: Pembuatan Feature Test**
   Tulis 15 skenario uji pada `PublicLacakPengajuanTest.php`.
7. **Langkah 7: Verifikasi Akhir Seluruh Test Suite**
   Jalankan `php artisan test` untuk memastikan seluruh pengujian (237 test sebelumnya + 15 test baru = 252 tests) lulus 100%.

---

## 16. Kriteria Keberhasilan

1. Token pelacakan memiliki entropi kriptografis minimal 128 bit (`random_bytes(16)`), membuat serangan brute force tidak praktis terutama dengan adanya rate limiting.
2. Database **hanya menyimpan hash SHA-256** (`kode_pengajuan_hash`) dengan unique index pencarian $O(\log n)$, tidak menyimpan token asli.
3. Token asli hanya diserahkan satu kali pada layar sukses pengajuan sewa.
4. Pencarian pelacakan menggunakan metode `POST` dengan proteksi CSRF dan rate limiting.
5. Token tidak pernah bocor ke URL, log aplikasi, session flash old input, atau riwayat peramban.
6. Formulir pencarian kembali bersih/kosong saat pencarian gagal.
7. Privasi data pemohon dan data internal kos terlindungi secara mutlak.
8. Data pengajuan lama (`NULL`) tidak mengalami error dan alur admin (ACC/Tolak) tetap berjalan 100%.
9. Seluruh rangkaian test otomatis lulus hijau (0 failed, 0 errors).

---
*Dokumen penyempurnaan akhir ini disusun dengan mematuhi prinsip akurasi teknis dan keamanan informasi tingkat tinggi, siap dijadikan panduan implementasi Tahap 6 setelah disetujui.*
