# LAPORAN IMPLEMENTASI TAHAP 6 — PELACAKAN STATUS PENGAJUAN SEWA

**Proyek:** `C:\xampp\htdocs\db_sewakos`
**Dokumen Acuan:** `RENCANA.md` & `TAHAP-6-RENCANA.md`
**Checkpoint Acuan:** `f336370` — *Tahap 5: Halaman Detail Kamar*
**Branch:** `master`
**Status Implementasi:** **SELESAI & LULUS 100% PENGUJIAN**
**Hasil Test Suite:** **261 passed, 1030 assertions (0 failed, 0 errors)**

---

## 1. Daftar File Baru dan Diubah

### A. File Baru (Untracked)
1. `database/migrations/2026_11_12_000001_add_kode_pengajuan_hash_to_pengajuan_table.php`
   Migration penambahan kolom `kode_pengajuan_hash` (`char(64)`, `nullable`, `unique`).
2. `resources/views/public/lacak-pengajuan.blade.php`
   Halaman Blade formulir pencarian dan tampilan hasil pelacakan status pengajuan sewa.
3. `tests/Feature/Public/PublicLacakPengajuanTest.php`
   Suite pengujian fitur lengkap mencakup 24 skenario pengujian baru.
4. `TAHAP-6-IMPLEMENTASI.md`
   Laporan komprehensif implementasi Tahap 6.

### B. File yang Diubah (Modified)
1. `app/Models/Pengajuan.php`
   - Menambahkan `kode_pengajuan_hash` ke `$fillable`.
   - Menambahkan `kode_pengajuan_hash` ke `$hidden` agar tidak bocor saat serialisasi array/JSON.
   - Menambahkan method generator token 128-bit `generateToken()` dan hasher `hashToken()`.
   - Menambahkan accessor privasi `getMaskedNamaAttribute()` dan `getMaskedNoHpAttribute()`.
2. `app/Http/Controllers/PublicController.php`
   - Memperbarui `kirimPengajuan`: generate token CSPRNG 128-bit, simpan hash ke DB, simpan token asli hanya ke session flash sekali pakai.
   - Menambahkan method `formLacakPengajuan` (`GET`).
   - Menambahkan method `prosesLacakPengajuan` (`POST`) dengan validasi format regex `^PENG-[0-9A-F]{32}$`, hashing SHA-256, pencarian database, masking data pribadi, dan pembersihan form tanpa old input saat gagal.
3. `routes/web.php`
   - Mendaftarkan rute publik `GET /lacak-pengajuan` (`public.pengajuan.lacak`).
   - Mendaftarkan rute publik `POST /lacak-pengajuan` (`public.pengajuan.proses-lacak`) dengan middleware `throttle:5,1` dan proteksi CSRF.
4. `resources/views/layouts/public.blade.php`
   - Menambahkan menu navigasi "Lacak Pengajuan" pada navbar publik.
5. `resources/views/public/pengajuan.blade.php`
   - Menambahkan kartu konfirmasi sukses pendaftaran dengan token pelacakan satu kali pakai, tombol salin kode (copy to clipboard), peringatan penyimpanan rahasia, serta tautan langsung untuk melacak status.

---

## 2. Penjelasan Migration

File: `database/migrations/2026_11_12_000001_add_kode_pengajuan_hash_to_pengajuan_table.php`

```php
Schema::table('pengajuan', function (Blueprint $table) {
    $table->char('kode_pengajuan_hash', 64)
          ->nullable()
          ->unique()
          ->after('id');
});
```

### Karakteristik & Kepatuhan:
- **Tipe Data:** `CHAR(64)` tepat sesuai output string heksadesimal SHA-256.
- **Nullable:** Kompatibel dengan data pengajuan lama yang sudah ada di database sebelum fitur ini dirilis.
- **Unique Index:** Menjamin tidak ada tabrakan hash dan mempercepat pencarian dengan kompleksitas $O(\log n)$.
- **Rollback:** Method `down()` menghapus index unik kemudian mendrop kolom `kode_pengajuan_hash`.
- **Isolasi Database:** Migration **TIDAK DIJALANKAN** pada database MySQL lokal XAMPP. Migration hanya dieksekusi otomatis oleh PHPUnit pada database SQLite in-memory (`:memory:`).

---

## 3. Generator dan Penyimpanan Token

1. **Entropi Kriptografis Minimal 128 Bit:**
   - Dihasilkan via `random_bytes(16)` (CSPRNG native PHP).
   - Dikonversikan menjadi string heksadesimal kapital 32 karakter dengan awalan `PENG-`:
     ```php
     public static function generateToken(): string
     {
         return 'PENG-' . strtoupper(bin2hex(random_bytes(16)));
     }
     ```
   - Contoh token: `PENG-A1B2C3D4E5F678901122334455667788` (total 37 karakter).
   - Ruang kunci mencapai $2^{128} \approx 3,4 \times 10^{38}$ kombinasi unik, membuat serangan brute force tidak praktis.
2. **Penyimpanan Hash SHA-256 (Zero-Plaintext):**
   - Token dinormalisasi (`strtoupper(trim($token))`) dan di-hash menggunakan SHA-256:
     ```php
     public static function hashToken(string $token): string
     {
         return hash('sha256', strtoupper(trim($token)));
     }
     ```
   - Database hanya menyimpan string 64-karakter hash pada kolom `kode_pengajuan_hash`.
   - Token asli dalam bentuk teks biasa **TIDAK PERNAH** disimpan di basis data dan **TIDAK PERNAH** dicatat ke dalam berkas log aplikasi.

---

## 4. Proses Pemberian Token Kepada Pemohon

1. **Pemberian Sekali Pakai (*One-Time Presentation*):**
   - Setelah transaksi penyimpanan record pengajuan di `kirimPengajuan` berhasil, token asli dikirim ke session flash:
     ```php
     return redirect()->route('public.pengajuan.form')
         ->with('success', '...')
         ->with('kode_pelacakan', $token);
     ```
2. **Antarmuka Konfirmasi:**
   - Halaman `public.pengajuan.form` mendeteksi `session('kode_pelacakan')` dan merender kartu sorotan khusus:
     - Tampilan kode dalam format monospace tebal.
     - Tombol interaktif "Salin Kode" dengan feedback visual `Tersalin!`.
     - Peringatan: *"Kode ini hanya ditampilkan satu kali dan tidak disimpan dalam bentuk teks biasa di sistem kami. Harap catat atau salin kode ini sebelum menutup halaman."*
3. **Keamanan URL & Riwayat:**
   - Token tidak pernah menjadi bagian dari URL atau query string.
   - Jika pengguna me-refresh halaman, session flash terhapus secara otomatis sehingga kode tidak tampil berulang.

---

## 5. Route Pelacakan

Dua rute publik didaftarkan pada `routes/web.php`:
1. `GET /lacak-pengajuan` (`public.pengajuan.lacak`):
   - Merender formulir input kode pelacakan.
   - Tidak memproses pencarian dari query string apapun.
2. `POST /lacak-pengajuan` (`public.pengajuan.proses-lacak`):
   - Menerima token melalui HTTP request body.
   - Dilindungi proteksi CSRF Laravel (`@csrf`).
   - Dibatasi oleh middleware rate limiting `throttle:5,1` (maksimal 5 request per menit per alamat IP).

---

## 6. Proses Pencarian Hash

Pada method `PublicController@prosesLacakPengajuan`:
1. Menerima input `kode_pelacakan` dari request body.
2. Normalisasi input: `strtoupper(trim($input))`.
3. Validasi ketat format hexadecimal kapital:
   ```php
   if (!preg_match('/^PENG-[0-9A-F]{32}$/', $rawToken)) { ... }
   ```
4. Menghitung hash SHA-256 dari input yang telah dinormalisasi.
5. Mencari record:
   ```php
   $pengajuan = Pengajuan::with('kamar')
       ->whereNotNull('kode_pengajuan_hash')
       ->where('kode_pengajuan_hash', $hash)
       ->first();
   ```
6. Jika tidak cocok atau format tidak sesuai, sistem menampilkan pesan error generik yang seragam:
   *"Kode pengajuan tidak ditemukan atau format tidak valid. Silakan periksa kembali kode Anda."*

---

## 7. Perlindungan Session dan Old Input

Untuk mencegah kebocoran kode pelacakan atau residu kode yang salah di sesi browser:
1. **Tidak Menggunakan `withInput()`:**
   Saat validasi atau pencarian gagal, controller mengembalikan view langsung dengan error generik tanpa memanggil `withInput()`.
2. **Tidak Ada Flash Token ke Session:**
   Token pencarian tidak pernah diflash ke session `_old_input`.
3. **Formulir Selalu Kosong Kembali:**
   Pada view `lacak-pengajuan.blade.php`, atribut `value` input teks sengaja diset `value=""` (tanpa `old('kode_pelacakan')`).
4. **Autocomplete Off:**
   Atribut `autocomplete="off"` diterapkan pada input kode pelacakan.

---

## 8. Perlindungan Privasi

Informasi yang disajikan pada hasil pelacakan disaring secara ketat:
1. **Data yang Ditampilkan:**
   - Label referensi bertopeng: `PENG-A1B2••••••••••••••••••••••••`
   - Status pengajuan aktual (`menunggu`, `disetujui`, `ditolak`) beserta pesan panduan ramah.
   - Nomor kamar dan tipe kamar.
   - Tarif sewa per bulan.
   - Tanggal pengajuan.
   - Waktu pemrosesan (`diproses_at`) hanya jika kolom tersebut telah terisi secara valid.
   - Nama pemohon disamarkan: `Ah*** Sy*****` via accessor `masked_nama`.
   - Nomor HP disamarkan: `0812****890` via accessor `masked_no_hp`.
2. **Data yang DILARANG & TIDAK DITAMPILKAN:**
   - Password atau kredensial akun penghuni baru (bahkan setelah ACC).
   - Nomor HP lengkap.
   - Alamat email lengkap.
   - Identitas admin pemroses (`diproses_oleh`).
   - Catatan internal admin atau keterangan pemohon.
   - Hash token (`kode_pengajuan_hash`).
   - Token asli plaintext input formulir.

---

## 9. Rate Limiting

- Diterapkan pada route `POST /lacak-pengajuan` menggunakan middleware bawaan Laravel:
  `throttle:5,1` (maksimal 5 percobaan per menit per IP).
- Percobaan ke-6 dalam jendela waktu 1 menit akan langsung ditolak dengan status HTTP 429 (*Too Many Requests*).
- Teruji secara otomatis pada test case `test_rate_limiting_bekerja`.

---

## 10. Feature Test

File test: `tests/Feature/Public/PublicLacakPengajuanTest.php`
Jumlah pengujian: **24 test case, 77 assertions (100% Passed)**

Daftar pengujian yang dijalankan:
1. `test_pengajuan_baru_menghasilkan_token`
2. `test_token_memiliki_format_yang_benar`
3. `test_token_memiliki_panjang_entropi_128_bit`
4. `test_token_asli_tidak_tersimpan_di_database`
5. `test_hash_sha256_tersimpan_dengan_benar`
6. `test_hash_dapat_digunakan_untuk_mencari_pengajuan`
7. `test_pengunjung_dapat_melacak_tanpa_login`
8. `test_kode_salah_tidak_membuka_informasi_pengajuan`
9. `test_id_numerik_tidak_dapat_digunakan_sebagai_kode`
10. `test_token_tidak_masuk_url`
11. `test_token_tidak_masuk_old_input`
12. `test_token_tidak_ditampilkan_kembali_setelah_pencarian_gagal`
13. `test_data_pemohon_disamarkan`
14. `test_catatan_internal_admin_tidak_ditampilkan`
15. `test_password_akun_penghuni_tidak_bocor_setelah_acc`
16. `test_status_menunggu_tampil_benar`
17. `test_status_berubah_setelah_acc`
18. `test_status_berubah_setelah_penolakan`
19. `test_token_tetap_berlaku_setelah_status_berubah`
20. `test_rate_limiting_bekerja`
21. `test_pengajuan_lama_tanpa_hash_tetap_dapat_diproses_admin`
22. `test_pengajuan_lama_tanpa_hash_tidak_menyebabkan_error`
23. `test_alur_acc_lama_tetap_berjalan`
24. `test_alur_penolakan_lama_tetap_berjalan`

---

## 11. Hasil Seluruh Test Suite (Regression Testing)

Perintah: `php artisan test`
Hasil eksekusi:
```json
{
  "tool": "phpunit",
  "result": "passed",
  "tests": 261,
  "passed": 261,
  "assertions": 1030,
  "duration_ms": 12170
}
```
**Statistik Perbandingan:**
- Checkpoint Tahap 5: 237 passed, 953 assertions.
- Tambahan Tahap 6: +24 tests, +77 assertions.
- Total Akhir Tahap 6: **261 passed, 1030 assertions (0 failed, 0 errors, 100% lulus)**.

---

## 12. Hasil `git diff --check`

Perintah: `git diff --check`
Hasil: **Bersih (Exit code 0, tidak ada trailing whitespace atau format error).**

---

## 13. Hasil `git status --short`

Perintah: `git status --short`
Output:
```
 M app/Http/Controllers/PublicController.php
 M app/Models/Pengajuan.php
 M resources/views/layouts/public.blade.php
 M resources/views/public/pengajuan.blade.php
 M routes/web.php
?? TAHAP-6-IMPLEMENTASI.md
?? TAHAP-6-RENCANA.md
?? database/migrations/2026_11_12_000001_add_kode_pengajuan_hash_to_pengajuan_table.php
?? resources/views/public/lacak-pengajuan.blade.php
?? tests/Feature/Public/PublicLacakPengajuanTest.php
```

---

## 14. Konfirmasi Database Lokal

- Database MySQL lokal XAMPP **TIDAK DIUBAH SAMA SEKALI**.
- Perintah `php artisan migrate` **TIDAK PERNAH DIJALANKAN** terhadap database lokal.
- Seluruh pengujian otomatis dijalankan secara aman pada SQLite in-memory (`:memory:`) sesuai konfigurasi `phpunit.xml`.
- File `.env` **TIDAK MENGALAMI PERUBAHAN**.

---

## 15. Konfirmasi Git Commit

- **TIDAK ADA COMMIT BARU YANG DIBUAT.**
- Checkpoint terakhir tetap: `f336370` (*Tahap 5: Halaman Detail Kamar*).
- Seluruh perubahan berada dalam status *uncommitted working tree* siap untuk diaudit dan diperiksa oleh pengguna.
