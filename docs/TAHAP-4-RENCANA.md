# TAHAP 4 — AUDIT DAN PERENCANAAN FITUR PENCARIAN DAN FILTER KAMAR

**Proyek:** `C:\xampp\htdocs\db_sewakos`
**Dokumen Acuan:** `RENCANA.md`
**Checkpoint Terakhir:** `23a6749` — Tahap 3: WhatsApp Assisted dan Reset Password Penghuni
**Status Tahap Ini:** **READ-ONLY & PLANNING** (Perencanaan, tidak ada kode aplikasi yang diubah)

---

## 1. KONDISI IMPLEMENTASI SAAT INI

Berdasarkan audit langsung pada kode sumber:

### A. Controller & Query (`app/Http/Controllers/PublicController.php`)
- Method `PublicController@kamar` saat ini mengambil seluruh data kamar kosong secara flat:
  ```php
  $kamars = Kamar::where('status_kamar', 'tersedia')
      ->orderBy('nomor_kamar')
      ->get();
  ```
- **Keterbatasan saat ini:**
  - Tidak ada pagination (menggunakan `->get()`).
  - Tidak ada penanganan parameter query pencarian (`q`) maupun filter harga/status.
  - Query terkunci mutlak pada status `'tersedia'`.

### B. View Publik (`resources/views/public/kamar.blade.php`)
- Memiliki Hero Section yang menampilkan statistik kamar siap huni dengan formula `{{ $kamars->count() }}`.
- Grid kartu kamar (Bootstrap `col-12 col-md-6 col-lg-4`):
  - Badge mengasumsikan seluruh kamar berstatus "Tersedia".
  - Tombol aksi selalu mengarahkan ke formulir pengajuan sewa:
    `route('public.pengajuan.form', ['kamar' => $k->id])`.
  - Jika kamar kosong, terdapat blok `@empty` dengan alert info dasar.
- Belum ada komponen formulir pencarian (input kata kunci, slider/input harga, filter status, tombol submit, dan tombol reset).

### C. Keterkaitan dengan Alur Pengajuan Sewa (`/ajukan-sewa`)
- Formulir pengajuan (`PublicController@formPengajuan`) hanya memuat kamar yang berstatus `tersedia`.
- Proses pengiriman pengajuan (`PublicController@kirimPengajuan`) memiliki validasi ketat level controller & database:
  ```php
  $kamar = Kamar::find($validated['kamar_id']);
  if (!$kamar || $kamar->status_kamar !== 'tersedia') {
      return back()->withInput()->withErrors(['kamar_id' => 'Kamar yang dipilih sudah tidak tersedia...']);
  }
  ```
- **Implikasi Desain:** Jika fitur filter mengizinkan pengunjung melihat kamar yang sudah terisi atau dalam perbaikan, tombol aksi pada kartu kamar non-tersedia tidak boleh membuka formulir pengajuan langsung (harus dalam keadaan *disabled* atau menampilkan informasi ketersediaan).

### D. Model & Skema Database (`app/Models/Kamar.php` & tabel `kamar`)
- Struktur tabel `kamar` saat ini:
  - `nomor_kamar`: `string` (unique)
  - `tipe_kamar`: `string`
  - `fasilitas`: `text` (nullable)
  - `harga_per_bulan`: `bigInteger`
  - `status_kamar`: `enum('tersedia', 'terisi', 'maintenance')`
- Semua atribut yang dibutuhkan untuk filter dan pencarian **sudah tersedia** di dalam skema database eksisting.

### E. Pengujian Otomatis Terkait (`tests/Feature/Public/CalonPenghuniTest.php`)
- Terdapat 10 pengujian otomatis yang mencakup katalog publik dan formulir pengajuan sewa.
- Pengujian kunci: `test_hanya_kamar_tersedia_yang_ditampilkan_di_publik` memverifikasi bahwa saat membuka rute `/` tanpa parameter, sistem hanya menampilkan kamar berstatus `tersedia`.
- Default behavior ini **wajib dipertahankan** agar pengujian eksisting tidak gagal.

---

## 2. FILE YANG PERLU DIUBAH / DIBUAT

| No | File | Tipe | Rencana Perubahan |
|:---:|---|:---:|---|
| 1 | `app/Http/Controllers/PublicController.php` | Modifikasi | Menambahkan penanganan Request filter & pencarian, query builder dinamis, pagination dengan query string, dan penghitungan total kamar siap huni. |
| 2 | `resources/views/public/kamar.blade.php` | Modifikasi | Menambahkan form filter/search bar responsif, penyesuaian kartu kamar sesuai status, empty state yang kontekstual, dan navigasi pagination. |
| 3 | `tests/Feature/Public/PublicKamarFilterTest.php` | File Baru | Menambahkan test suite komprehensif khusus untuk menguji pencarian, seluruh jenis filter, kombinasi filter, dan persistensi pagination. |

> **Catatan:** Tidak ada perubahan pada rute (`routes/web.php`) karena rute `GET /` (`public.kamar`) sudah ada dan cukup menangani query string.

---

## 3. RENCANA PERUBAHAN DETAIL

### A. Logika Controller (`PublicController@kamar`)
Query kamar akan dibangun secara dinamis menggunakan `when()` pada Query Builder:
1. **Pencarian Nomor Kamar (`q`):**
   ```php
   $query->when($request->filled('q'), function ($q) use ($request) {
       $keyword = trim($request->input('q'));
       $q->where(function ($sub) use ($keyword) {
           $sub->where('nomor_kamar', 'like', "%{$keyword}%")
               ->orWhere('tipe_kamar', 'like', "%{$keyword}%");
       });
   });
   ```
2. **Filter Rentang Harga (`harga_min` & `harga_max`):**
   ```php
   $query->when($request->filled('harga_min'), fn($q) => $q->where('harga_per_bulan', '>=', (int) preg_replace('/\D/', '', $request->input('harga_min'))));
   $query->when($request->filled('harga_max'), fn($q) => $q->where('harga_per_bulan', '<=', (int) preg_replace('/\D/', '', $request->input('harga_max'))));
   ```
3. **Filter Status Ketersediaan (`status`):**
   - Jika parameter `status` kosong atau tidak diisi: **Default ke `'tersedia'`** (menjamin kompatibilitas mundur 100%).
   - Jika `status === 'semua'`: Mengabaikan filter status (menampilkan semua status).
   - Jika `status === 'terisi'` atau `'maintenance'`: Menyesuaikan dengan status yang dipilih.
4. **Pagination & Query String Preservation:**
   - Menggunakan `paginate(9)->withQueryString()` (9 kartu per halaman, simetris untuk grid 3-kolom desktop dan 2-kolom tablet).
   - Statistik kamar di hero banner: Dipisahkan ke query agregat mandiri `Kamar::where('status_kamar', 'tersedia')->count()` agar angka "Kamar Siap Huni" tidak tereduksi hanya sebatas data di halaman paginasi aktif.

### B. Antarmuka Pengguna (UI/UX)
1. **Form Filter & Pencarian:**
   - Diletakkan di bawah Hero Section dalam sebuah Card berdesain elegan khas Sistem Kos (warna dasar krem lembut `#FAF6F0`, border `--border-krem`, aksen tombol bata `--primary-bata`).
   - Elemen formulir:
     - Input pencarian kata kunci (nomor/tipe kamar).
     - Input angka harga minimum (dengan placeholder misal: "Rp 500.000").
     - Input angka harga maksimum (dengan placeholder misal: "Rp 2.000.000").
     - Dropdown status: "Hanya Tersedia (Default)", "Semua Status", "Sedang Terisi", "Dalam Perbaikan".
     - Tombol "Terapkan Filter" (warna bata).
     - Tombol "Reset Filter" (hanya muncul atau aktif jika ada parameter filter yang sedang diterapkan, membawa pengguna kembali ke rute `public.kamar` bersih).
2. **Kartu Kamar Multi-Status:**
   - Status `tersedia`: Badge hijau "Tersedia", tombol aktif "Ajukan Sewa Kamar Ini".
   - Status `terisi`: Badge abu-abu "Terisi", tombol disabled "Kamar Sudah Terisi" (mencegah klik pengajuan).
   - Status `maintenance`: Badge oranye "Perbaikan", tombol disabled "Sedang Pemeliharaan".
3. **Empty State:**
   - Jika hasil pencarian nihil, tampilkan pesan informatif: *"Tidak ada kamar yang sesuai dengan kriteria pencarian Anda."* beserta tombol pintas *"Hapus Filter"* untuk mereset pencarian.
4. **Tampilan Responsif:**
   - Desktop (`col-lg`): Input tertata horizontal rapi dalam 1 baris grid.
   - Mobile (`col-12`): Input otomatis bertumpuk vertikal dengan *tap-target* yang nyaman tanpa merusak tata letak.

---

## 4. ANALISIS RISIKO REGRESI

| Potensi Risiko | Dampak | Strategi Mitigasi |
|---|---|---|
| **Patahnya tes eksisting `test_hanya_kamar_tersedia_yang_ditampilkan_di_publik`** | Gagal tes jika default query berubah menampilkan semua status. | Parameter `status` secara default wajib bernilai `'tersedia'` bila request tidak menyertakan filter `status`. |
| **Calon penghuni mengajukan kamar yang statusnya 'terisi' atau 'maintenance'** | Integritas data terganggu jika kamar penuh diajukan. | Tombol kartu pada kamar non-tersedia dinonaktifkan (`disabled` / tanpa link). Validasi controller pengajuan tetap menjadi lapisan pengaman ganda. |
| **Statistik total kamar di Hero Banner menjadi tidak akurat karena paginasi** | Tampilan statistik hanya menghitung jumlah kamar di halaman aktif (maks 9). | Pisahkan penghitungan total kamar siap huni menggunakan query agregasi terpisah (`Kamar::where('status_kamar', 'tersedia')->count()`). |
| **Hilangnya parameter filter saat berpindah halaman paginasi** | Pengguna klik halaman 2 dan filter ter-reset ke awal. | Wajib menggunakan `->withQueryString()` pada pemanggilan metode paginasi di controller. |

---

## 5. SKENARIO PENGUJIAN OTOMATIS

Akan dibuat berkas tes baru: `tests/Feature/Public/PublicKamarFilterTest.php` yang memuat skenario:
1. **Pencarian Nomor Kamar:**
   - Mencari nomor kamar persis (misal "A101") hanya menampilkan kamar bersangkutan.
   - Mencari sebagian kata kunci (misal "A1") menampilkan kamar yang cocok.
   - Mencari kata kunci yang tidak ada menghasilkan *empty state*.
2. **Filter Rentang Harga:**
   - Filter `harga_min`: Menampilkan hanya kamar dengan harga $\ge$ minimum.
   - Filter `harga_max`: Menampilkan hanya kamar dengan harga $\le$ maksimum.
   - Filter rentang harga (`harga_min` dan `harga_max`): Menampilkan kamar dalam rentang tersebut.
3. **Filter Status Ketersediaan:**
   - Default request (tanpa query string) hanya menampilkan kamar berstatus `'tersedia'`.
   - Filter `status=terisi` hanya menampilkan kamar yang sedang terisi.
   - Filter `status=semua` menampilkan seluruh kamar terlepas dari statusnya.
4. **Kombinasi Filter:**
   - Menggabungkan pencarian nomor kamar + rentang harga + status ketersediaan.
5. **Persistensi Paginasi:**
   - Memastikan tautan halaman berikutnya mempertahankan seluruh parameter query pencarian (`q`, `harga_min`, `harga_max`, `status`).
6. **Integritas Tombol Aksi:**
   - Memastikan kamar berstatus `terisi` tidak memiliki tautan aktif menuju formulir pengajuan sewa.

---

## 6. ESTIMASI KOMPLEKSITAS & KEBUTUHAN DATABASE

- **Apakah Migration Diperlukan?**
  **TIDAK DIPERLUKAN.** Kolom `nomor_kamar`, `tipe_kamar`, `fasilitas`, `harga_per_bulan`, dan `status_kamar` sudah ada pada tabel `kamar`.
- **Kebutuhan Dependency Eksternal:**
  **TIDAK ADA.** Cukup memanfaatkan Bootstrap 5.3 bawaan proyek dan Eloquent Query Builder Laravel.
- **Tingkat Kompleksitas:**
  **Rendah ke Sedang (Low-to-Medium).** Pekerjaan berfokus murni pada query filtering, penataan view Blade responsif, dan pengujian otomatis.

---
*Rencana selesai disusun. Menunggu persetujuan sebelum implementasi dilakukan.*
