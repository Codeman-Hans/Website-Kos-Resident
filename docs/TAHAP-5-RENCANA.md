# TAHAP 5 — AUDIT DAN PERENCANAAN HALAMAN DETAIL KAMAR

**Proyek:** `C:\xampp\htdocs\db_sewakos`
**Dokumen Acuan:** `RENCANA.md`
**Checkpoint Terakhir:** `64dabab` — Tahap 4: Fitur Pencarian dan Filter Kamar
**Sifat Dokumen:** **AUDIT & PERENCANAAN (READ-ONLY)** — Tidak ada kode aplikasi atau skema basis data yang diubah pada tahap ini.

---

## 1. KONDISI APLIKASI SAAT INI

1. **Katalog Kamar Publik (`GET /` via `PublicController@kamar`):**
   - Menampilkan daftar kamar kos dalam bentuk kartu grid responsif (Bootstrap 5.3, 3 kolom di desktop, 1 kolom di mobile).
   - Memiliki fitur pencarian nomor/tipe kamar (`q`), filter rentang harga inklusif (`harga_min` dan `harga_max`), filter status ketersediaan (`status`), tombol reset, dan paginasi 9 item per halaman (`paginate(9)->withQueryString()`).
   - Setiap kartu kamar merangkum informasi dasar: ilustrasi visual SVG tipe kamar, badge status ketersediaan, nomor kamar, tipe kamar, tarif sewa per bulan, badge fasilitas, dan tombol aksi "Ajukan Sewa Kamar Ini" (untuk kamar berstatus `tersedia`) atau tombol *disabled* (untuk kamar `terisi` dan `maintenance`).
2. **Keterbatasan Saat Ini:**
   - Belum tersedia halaman khusus bagi pengunjung publik untuk melihat informasi kamar secara komprehensif (*Detail Kamar*). Seluruh informasi saat ini dipadatkan di dalam kartu katalog.
   - Kartu katalog kamar belum memiliki tautan menuju halaman detail. Calon penghuni yang ingin melihat rincian ketentuan sewa, spesifikasi tipe kamar, atau fasilitas lengkap harus langsung menuju formulir pengajuan sewa (`/ajukan-sewa`).
3. **Rute Terkait Kamar Eksisting:**
   - Rute publik: `GET /` (`public.kamar`), `GET /ajukan-sewa` (`public.pengajuan.form`), dan `POST /ajukan-sewa` (`public.pengajuan.kirim`).
   - Rute internal Admin: `Route::resource('kamar', ...)` yang mencakup rute `GET /kamar/{kamar}` (`kamar.show`). Rute ini berada di bawah middleware ketat `['auth', 'force.change', 'role:admin']` dan menyajikan antarmuka manajemen internal admin (`resources/views/kamar/show.blade.php`).

---

## 2. KESESUAIAN FITUR DENGAN `RENCANA.md`

- Berdasarkan **`RENCANA.md` Bagian "Aktor dan hak akses — 1. Calon Penghuni (tanpa login)"**:
  > *"Melihat daftar kamar tersedia (nomor, tipe, fasilitas, harga/bulan)"*
- Berdasarkan **`AUDIT_INVENTARIS_FITUR.md`**:
  > *"Belum ada halaman terpisah untuk Detail Kamar lengkap (semua info diringkas di kartu katalog)."*
- **Justifikasi Kebutuhan:**
  Halaman detail kamar publik merupakan ekstensi alami dari katalog kamar yang memperkaya pengalaman calon penghuni dalam mengeksplorasi hunian sebelum memutuskan untuk mengisi formulir pengajuan sewa. Halaman detail memungkinkan calon penghuni membaca spesifikasi kamar dengan lebih nyaman, memahami ketentuan sewa, dan memastikan kesesuaian fasilitas tanpa terburu-buru mengisi data pribadi di formulir pengajuan.
- Fitur ini tetap berpegang teguh pada batasan `RENCANA.md`: tidak menambahkan peran baru, tidak mengubah alur pengajuan sewa, dan tidak memerlukan login bagi pengunjung publik.

---

## 3. FITUR DETAIL KAMAR: SUDAH ADA VS BELUM ADA

| Komponen Fitur | Status Saat Ini | Rencana Tahap 5 |
|---|:---:|---|
| **Halaman Detail Publik Mandiri** | Belum Ada | Dibuat view baru `resources/views/public/detail-kamar.blade.php` berbasis `layouts/public.blade.php`. |
| **Rute Detail Publik** | Belum Ada | Ditambahkan rute `GET /detail-kamar/{kamar}` bernama `public.kamar.detail`. |
| **Data Atribut Kamar** (Nomor, Tipe, Harga, Status, Fasilitas) | Sudah Ada di DB | Ditampilkan secara terstruktur dan terinci pada halaman detail. |
| **Ilustrasi Visual Kamar** | Sudah Ada (SVG Partial) | Menggunakan komponen SVG responsif `@include('public.partials.kamar-illustration')`. |
| **Foto Fisik Kamar (File Upload)** | Tidak Ada di DB | **Tidak didukung & tidak perlu ditambahkan** (sesuai ERD `RENCANA.md`). Mengandalkan ilustrasi SVG representatif yang konsisten. |
| **Tombol Ajukan Sewa Terintegrasi** | Sebagian (hanya di katalog) | Tombol "Ajukan Sewa Kamar Ini" menghubungkan langsung ke formulir pengajuan dengan kamar otomatis terpilih (`?kamar={id}`). |
| **Proteksi Kamar Non-Tersedia** | Sebagian (hanya di katalog & controller) | Halaman detail menampilkan status terisi/pemeliharaan secara transparan dan tombol pengajuan dinonaktifkan (*disabled*). |
| **Tautan Navigasi dari Katalog ke Detail** | Belum Ada | Menambahkan tombol "Lihat Detail" atau tautan judul pada setiap kartu di katalog utama (`public.kamar`). |

---

## 4. RANCANGAN ALUR PENGGUNA (USER FLOW)

```
[ Pengunjung Membuka Katalog (GET /) ]
                  │
                  ▼
[ Menemukan Kamar & Klik "Lihat Detail" ]
                  │
                  ▼
[ Halaman Detail Kamar (GET /detail-kamar/{id}) ]
                  │
        ┌─────────┴─────────┐
        ▼                   ▼
 (Status: Tersedia)   (Status: Terisi / Maintenance)
        │                   │
        ▼                   ▼
[ Tombol "Ajukan Sewa" ]  [ Tombol Disabled + Badge Info ]
        │                   │
        ▼                   ▼
[ Form Ajukan Sewa ]      [ Tombol "Kembali ke Katalog" ]
(/ajukan-sewa?kamar={id})
```

1. Calon penghuni membuka katalog utama `/` dan melakukan pencarian/filter.
2. Calon penghuni tertarik pada kamar tertentu dan mengklik tautan **"Detail"** pada kartu kamar.
3. Sistem memvalidasi ID kamar:
   - Jika ID valid: sistem menyajikan halaman detail kamar dengan ilustrasi, spesifikasi, dan rincian fasilitas.
   - Jika ID tidak ditemukan: sistem menampilkan respons **HTTP 404 (Not Found)** standar.
4. Pada halaman detail:
   - Jika kamar **Tersedia**: tersedia tombol utama *"Ajukan Sewa Kamar Ini"* yang mengarahkan pengguna ke `/ajukan-sewa?kamar={id}` dengan kamar otomatis terpilih.
   - Jika kamar **Terisi / Maintenance**: tombol pengajuan berstatus *disabled* dengan pesan penjelasan bahwa kamar sedang ditempati atau dalam perawatan, serta disediakan tombol *"Kembali ke Katalog"*.
5. Calon penghuni dapat kembali ke katalog kapan saja menggunakan navigasi *Breadcrumb* di bagian atas halaman.

---

## 5. RANCANGAN TAMPILAN HALAMAN DETAIL

### A. Panduan Desain & Tata Letak
- **Layout Dasar:** Menggunakan `resources/views/layouts/public.blade.php`.
- **Warna Identitas:**
  - Merah Bata (`--primary-bata: #B85042`) untuk aksen utama, judul, harga, dan tombol aksi primer.
  - Krem Lembut (`--bg-krem: #FBF9F5`, `--border-krem: #EAE5DC`) untuk latar belakang dan garis batas kartu.
- **Responsivitas:** Menggunakan grid Bootstrap 5.3:
  - **Desktop (Layar Lebar):** Tata letak 2 kolom (Kolom kiri 7/12: ilustrasi visual, rincian fasilitas lengkap, deskripsi spesifikasi; Kolom kanan 5/12: kartu ringkasan tarif sewa, status badge ketersediaan, tombol pengajuan sewa, dan informasi kontak/bantuan).
  - **Mobile (Layar HP):** Tata letak tumpuk vertikal (*single column*) yang ringkas dan ramah sentuhan.

### B. Komponen Antarmuka yang Dirancang
1. **Breadcrumb Navigasi:**
   `Katalog Kamar / Detail Kamar {nomor_kamar}`
2. **Header Kamar:**
   - Judul besar: `Kamar {nomor_kamar}`.
   - Subjudul tipe kamar: `Tipe: {tipe_kamar}`.
   - Badge ketersediaan: Hijau untuk *Tersedia*, Abu-abu untuk *Terisi*, Oranye/Kuning untuk *Dalam Pemeliharaan*.
3. **Bagian Visual:**
   - Ilustrasi representasi kamar berbasis SVG (`@include('public.partials.kamar-illustration', ['kamar' => $kamar])`).
   - Keterangan *disclaimer* bahwa ilustrasi merupakan representasi visual arsitektural tipe kamar.
4. **Rincian Fasilitas & Spesifikasi:**
   - Fasilitas diparsing dari teks koma/baris menjadi grid badge atau checklist menarik (misal: "Kasur & Bantal", "Kamar Mandi Dalam", "Meja Belajar", "Lemari Pakaian", dll.).
   - Informasi pola pembayaran: bulanan (sesuai ERD `pola_bayar: bulanan`).
5. **Kartu Aksi Sewa (Sidebar / Call-to-Action Card):**
   - Rincian harga sewa: `Rp {harga}/bulan`.
   - Informasi tambahan: konfirmasi via WhatsApp, tanpa biaya registrasi.
   - Tombol utama:
     - Jika `tersedia`: Tombol primer merah bata *"Ajukan Sewa Kamar Ini"*.
     - Jika `terisi`: Tombol sekunder nonaktif *"Kamar Sedang Terisi"*.
     - Jika `maintenance`: Tombol outline nonaktif *"Kamar Dalam Pemeliharaan"*.
   - Tombol sekunder: *"Kembali ke Katalog Kamar"*.

---

## 6. DAFTAR FILE YANG KEMUNGKINAN AKAN DIUBAH / DIBUAT

| No | File | Status | Peran Perubahan |
|:---:|---|:---:|---|
| 1 | `routes/web.php` | Modifikasi | Menambahkan rute publik `GET /detail-kamar/{kamar}` dengan nama `public.kamar.detail`. |
| 2 | `app/Http/Controllers/PublicController.php` | Modifikasi | Menambahkan method `detailKamar(Kamar $kamar)` untuk merender view detail. |
| 3 | `resources/views/public/detail-kamar.blade.php` | Berkas Baru | View Blade antarmuka detail kamar publik responsif. |
| 4 | `resources/views/public/kamar.blade.php` | Modifikasi | Menambahkan tombol/tautan "Lihat Detail" pada setiap kartu kamar di katalog. |
| 5 | `tests/Feature/Public/PublicKamarDetailTest.php` | Berkas Baru | Test suite otomatis untuk memverifikasi fungsionalitas dan keamanan halaman detail. |

---

## 7. APAKAH MIGRATION DIPERLUKAN?

### Kesimpulan: **TIDAK MEMERLUKAN MIGRATION.**

**Alasan Teknis & Bisnis:**
1. **Kelengkapan Skema Eksisting:**
   Tabel `kamar` telah memiliki seluruh atribut yang disyaratkan oleh proposal dan `RENCANA.md`:
   - `nomor_kamar` (`string`, unik)
   - `tipe_kamar` (`string`)
   - `fasilitas` (`text`, nullable)
   - `harga_per_bulan` (`bigInteger`)
   - `status_kamar` (`enum: 'tersedia', 'terisi', 'maintenance'`)
2. **Kesesuaian dengan ERD `RENCANA.md`:**
   Pada ERD resmi `RENCANA.md` (baris 49), tidak ada kolom `foto` atau `deskripsi_panjang`. Penggunaan representasi visual ilustrasi SVG pada `public.partials.kamar-illustration` telah terbukti berjalan stabil dan elegan di seluruh halaman aplikasi.
3. **Pencegahan Efek Samping Berantai (*Scope Creep*):**
   Menambahkan kolom upload foto atau deskripsi baru akan memaksa modifikasi skema database, controller admin kamar, form request validasi upload, penyimpanan file di storage, dan pengujian admin kamar yang sudah lulus 100%. Menjaga struktur database tetap utuh menjamin stabilitas aplikasi.

---

## 8. RISIKO KEAMANAN DAN STRATEGI PENCEGAHANNYA

| Potensi Risiko | Tingkat Risiko | Strategi Pencegahan |
|---|:---:|---|
| **Tabrakan Rute (*Route Collision*) dengan Admin** | Tinggi | Admin memiliki rute `GET /kamar/{kamar}` (`kamar.show`). Rute detail publik **wajib menggunakan URI yang berbeda**, yaitu `GET /detail-kamar/{kamar}` dengan nama rute `public.kamar.detail`, agar tidak mengganggu otorisasi admin. |
| **Eksfiltrasi Data Pribadi Penghuni (Privasi/PDP)** | Tinggi | Pada kamar yang berstatus `terisi`, halaman detail publik **tidak boleh memuat relasi penghuni** (`$kamar->sewa` atau nama penyewa). Query detail kamar harus murni mengambil atribut fisik kamar tanpa memuat identitas penghuni yang sedang menempati. |
| **Manipulasi ID Kamar Tidak Valid** | Rendah | Menggunakan *Route Model Binding* (`detailKamar(Kamar $kamar)`). Jika pengunjung mengakses ID acak (misal `/detail-kamar/9999`), Laravel otomatis menghasilkan respons **HTTP 404 Not Found**. |
| **Bypass Tombol Disabled untuk Sewa Kamar Penuh** | Sedang | Tombol pada kamar terisi berstatus *disabled* dan tidak memiliki tautan. Selain itu, lapisan pengaman server pada `PublicController::kirimPengajuan` tetap memverifikasi status `tersedia` di level database dan menolak request manipulasi. |
| **Paparan Menu Admin ke Pengunjung Publik** | Sedang | View detail publik menggunakan layout `layouts.public` yang tidak memiliki sidebar/navigasi admin dan tidak mengekspos rute internal. |

---

## 9. RENCANA FEATURE TEST (`PublicKamarDetailTest.php`)

Test suite baru akan dibuat pada `tests/Feature/Public/PublicKamarDetailTest.php` dengan skenario:

1. **Akses Halaman Detail Kamar Tersedia:**
   - Memastikan rute `public.kamar.detail` dapat diakses pengunjung publik (status HTTP 200).
   - Memverifikasi keberadaan informasi nomor kamar, tipe kamar, tarif sewa (format Rupiah), dan fasilitas.
   - Memverifikasi keberadaan tombol "Ajukan Sewa Kamar Ini" yang mengarah ke `/ajukan-sewa?kamar={id}`.
2. **Akses Halaman Detail Kamar Terisi:**
   - Mengakses detail kamar berstatus `terisi`.
   - Memverifikasi status badge menunjukkan "Terisi".
   - Memverifikasi tombol pengajuan berstatus *disabled* dan tidak memuat tautan aktif ke formulir sewa.
   - Memverifikasi nama/identitas penghuni kamar **tidak bocor** ke antarmuka publik.
3. **Akses Halaman Detail Kamar Maintenance:**
   - Mengakses detail kamar berstatus `maintenance`.
   - Memverifikasi badge "Dalam Pemeliharaan" dan tombol pengajuan nonaktif.
4. **Penanganan ID Kamar Tidak Ditemukan:**
   - Mengakses ID kamar yang tidak ada di database (misal `/detail-kamar/99999`).
   - Memverifikasi respons server menghasilkan status **HTTP 404**.
5. **Integritas Tautan dari Katalog Kamar:**
   - Membuka katalog kamar `/` dan memastikan kartu kamar memiliki tautan detail yang mengarah ke rute detail kamar yang sesuai.

---

## 10. SKENARIO PENGUJIAN MANUAL DI BROWSER

1. **Akses Katalog:** Buka `http://localhost/db_sewakos/public/` atau `http://127.0.0.1:8000/`.
2. **Navigasi ke Detail:** Klik tombol *"Detail"* pada salah satu kamar yang berstatus tersedia.
3. **Periksa Konten Detail:** Pastikan nomor kamar, tipe kamar, tarif bulanan, daftar fasilitas, dan ilustrasi tampil simetris dan rapi.
4. **Uji Tombol Ajukan Sewa:** Klik tombol *"Ajukan Sewa Kamar Ini"*, pastikan diarahkan ke formulir pengajuan `/ajukan-sewa` dengan kamar yang bersangkutan otomatis terpilih pada dropdown.
5. **Uji Detail Kamar Terisi:** Gunakan filter di katalog untuk menampilkan *"Kamar Terisi"*, klik detail kamar terisi, pastikan tombol pengajuan nonaktif (*disabled*) dan tidak ada data nama penghuni yang tampil.
6. **Uji Breadcrumb:** Klik tautan breadcrumb *"Katalog Kamar"*, pastikan kembali ke halaman katalog dengan lancar.
7. **Uji URL Tidak Valid:** Coba ketik URL `/detail-kamar/99999` di address bar browser, pastikan muncul halaman 404 standar yang aman.
8. **Uji Tampilan Mobile:** Buka mode inspeksi peramban (*toggle device toolbar* / lebar layar $\le 576\text{px}$), pastikan halaman detail tertata vertikal rapi, teks mudah dibaca, dan tombol aksi mudah ditekan dengan jari.

---

## 11. URUTAN IMPLEMENTASI YANG PALING AMAN

Jika rencana ini disetujui, urutan pengerjaan yang disarankan:

1. **Langkah 1:** Tambahkan rute publik `GET /detail-kamar/{kamar}` di `routes/web.php` (tanpa mengubah rute admin eksisting).
2. **Langkah 2:** Buat method `detailKamar(Kamar $kamar)` pada `app/Http/Controllers/PublicController.php`.
3. **Langkah 3:** Buat berkas tampilan `resources/views/public/detail-kamar.blade.php` berbasis `layouts.public`.
4. **Langkah 4:** Tambahkan tombol tautan *"Lihat Detail"* pada kartu kamar di `resources/views/public/kamar.blade.php`.
5. **Langkah 5:** Buat berkas tes fitur `tests/Feature/Public/PublicKamarDetailTest.php` untuk memvalidasi seluruh skenario.
6. **Langkah 6:** Jalankan seluruh test suite (`php artisan test`) untuk memastikan seluruh 225 tes lama tetap lulus 100% ditambah tes baru Tahap 5.
7. **Langkah 7:** Periksa kebersihan Git (`git diff --check`, `git status --short`).

---

## 12. KRITERIA KEBERHASILAN TAHAP 5

1. Calon penghuni dapat mengakses halaman detail kamar publik secara cepat dan lancar tanpa login.
2. Seluruh informasi kamar (nomor, tipe, harga, status, rincian fasilitas) tersaji secara jelas, informatif, dan konsisten dengan palet desain aplikasi (merah bata `#B85042` dan krem `#FBF9F5`).
3. Kamar tersedia dapat langsung diajukan sewa via tombol aksi menuju `/ajukan-sewa?kamar={id}`.
4. Kamar terisi dan kamar pemeliharaan memiliki proteksi tombol nonaktif (*disabled*) dan tidak membocorkan identitas pribadi penyewa lama.
5. URL kamar tidak valid menghasilkan HTTP 404 tanpa memicu error 500.
6. Tidak terjadi konflik rute dengan antarmuka manajemen kamar milik Admin (`kamar.show`).
7. Seluruh pengujian otomatis lama (225 tests, 907 assertions) tetap lulus 100%, ditambah pengujian baru Tahap 5 yang hijau sempurna.
8. Tidak ada migrasi baru, tidak ada perubahan `.env`, tidak ada modifikasi data MySQL, dan tidak ada commit Git tanpa instruksi.

---
*Dokumen TAHAP-5-RENCANA.md selesai disusun. Menunggu peninjauan dan persetujuan sebelum tahap implementasi dimulai.*
