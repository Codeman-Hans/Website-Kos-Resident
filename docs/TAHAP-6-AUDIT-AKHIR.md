# AUDIT BACA-SAJA POST-IMPLEMENTASI TAHAP 6 — PELACAKAN STATUS PENGAJUAN SEWA

**Proyek:** `C:\xampp\htdocs\db_sewakos`
**Tanggal Audit:** 18 November 2026
**Checkpoint Acuan:** `f336370` — *Tahap 5: Halaman Detail Kamar*
**Branch:** `master`
**Sifat Audit:** **STRICTLY READ-ONLY AUDIT** (Tanpa modifikasi kode, database, skema, `.env`, atau Git commit)
**Status Audit:** **LULUS PENUH (PASS - 0 Masalah Ditemukan)**
**Hasil Test Suite Otomatis:** **261 passed, 1030 assertions (0 failed, 0 errors)**

---

## 1. Hasil Audit Migration

File yang diperiksa: `database/migrations/2026_11_12_000001_add_kode_pengajuan_hash_to_pengajuan_table.php`

| Kriteria Pemeriksaan | Hasil Verifikasi | Status |
|---|---|:---:|
| Tipe data kolom | Menggunakan `$table->char('kode_pengajuan_hash', 64)` tepat sesuai output string heksadesimal SHA-256. | **Sesuai** |
| Nullable | Ditetapkan `->nullable()` sehingga kompatibel penuh dengan data pengajuan lama yang belum memiliki token. | **Sesuai** |
| Unique index | Memiliki indeks unik `->unique()` untuk mencegah tabrakan hash dan mempercepat pencarian terindeks dengan kompleksitas $O(\log n)$. | **Sesuai** |
| Penempatan kolom | Diletakkan rapi setelah kolom `id` (`->after('id')`). | **Sesuai** |
| Rollback (`down()`) | Method `down()` mendrop index unik `dropUnique(['kode_pengajuan_hash'])` terlebih dahulu sebelum mendrop kolom `dropColumn('kode_pengajuan_hash')`. | **Sesuai** |
| Isolasi MySQL Lokal | File migration hanya ada di direktori project dan **TIDAK PERNAH DIJALANKAN** pada database MySQL lokal XAMPP. | **Sesuai** |

---

## 2. Hasil Audit Database Testing

File yang diperiksa: `phpunit.xml` (baris 20–35)

```xml
<php>
    <env name="APP_ENV" value="testing"/>
    <env name="DB_CONNECTION" value="sqlite"/>
    <env name="DB_DATABASE" value=":memory:"/>
</php>
```

| Parameter | Hasil Verifikasi | Status |
|---|---|:---:|
| Driver Database Test | Menggunakan SQLite in-memory (`:memory:`). | **Terisolasi** |
| Proteksi Database Operasional | Tidak ada koneksi atau eksekusi query terhadap database MySQL lokal XAMPP saat test berjalan. | **Aman** |
| Kerahasiaan `.env` | File `.env` tidak dibaca maupun dimodifikasi; seluruh environment pengujian dikontrol dari `phpunit.xml`. | **Aman** |

---

## 3. Hasil Audit Generator dan Hash Token

File yang diperiksa: `app/Models/Pengajuan.php`

| Kriteria Pemeriksaan | Bukti Kode Aktual | Status |
|---|---|:---:|
| Sumber Entropi Kriptografis | Menggunakan `random_bytes(16)` (CSPRNG native PHP) dengan total entropi 128 bit. | **Sesuai** |
| Format Representasi | Format `PENG-` diikuti 32 karakter heksadesimal kapital via `'PENG-' . strtoupper(bin2hex(random_bytes(16)))`. | **Sesuai** |
| Normalisasi & Hashing | Fungsi `hashToken()` menormalisasi input via `strtoupper(trim($token))` dan menghitung `hash('sha256', $normalized)`. | **Sesuai** |
| Penyimpanan Zero-Plaintext | Kolom `kode_pengajuan_hash` hanya menyimpan hash 64 karakter heksadesimal; token plaintext tidak pernah disimpan di database. | **Sesuai** |
| Proteksi Log & Serialisasi | Kolom `kode_pengajuan_hash` dimasukkan ke dalam `protected $hidden = ['kode_pengajuan_hash'];` sehingga tidak akan terekspos saat model diubah ke array atau JSON. | **Sesuai** |
| Zero Logging Policy | Token plaintext tidak dicatat ke log aplikasi Laravel (`storage/logs/laravel.log`). | **Sesuai** |
| Penanganan Kegagalan Simpan | Token hanya diberikan ke session flash setelah query `Pengajuan::create(...)` berhasil dijalankan. | **Sesuai** |

---

## 4. Hasil Audit Penyajian Token dan Session

File yang diperiksa:
- `app/Http/Controllers/PublicController.php` (method `kirimPengajuan`, baris 148–151)
- `resources/views/public/pengajuan.blade.php` (baris 24–84)

| Kriteria Pemeriksaan | Hasil Verifikasi | Status |
|---|---|:---:|
| Pemberian Sekali Pakai | Menggunakan `->with('kode_pelacakan', $token)` sebagai session flash. Token otomatis hilang setelah halaman di-refresh. | **Sesuai** |
| Proteksi URL | Token tidak pernah disematkan ke URL atau query string. | **Sesuai** |
| Antarmuka Konfirmasi | Panel sukses menampilkan kode pelacakan dalam font monospace tebal dan tombol salin interaktif (*copy to clipboard*). | **Sesuai** |
| Edukasi Pengguna | Terdapat peringatan tegas bahwa kode hanya ditampilkan satu kali dan wajib disimpan mandiri. | **Sesuai** |
| Isolasi dari Admin & Penghuni | Token pelacakan tidak ditampilkan pada tabel pengajuan admin maupun portal penghuni. | **Sesuai** |

---

## 5. Hasil Audit Route dan Pencarian

File yang diperiksa:
- `routes/web.php` (baris 15–18)
- `app/Http/Controllers/PublicController.php` (method `formLacakPengajuan` & `prosesLacakPengajuan`, baris 153–198)

| Parameter | Implementasi Aktual | Status |
|---|---|:---:|
| Route `GET /lacak-pengajuan` | Bernama `public.pengajuan.lacak`. Hanya merender form pencarian kosong dan mengabaikan seluruh parameter query string GET. | **Sesuai** |
| Route `POST /lacak-pengajuan` | Bernama `public.pengajuan.proses-lacak`. Menerima token melalui request body dan dilindungi token CSRF `@csrf`. | **Sesuai** |
| Rate Limiting | Dilindungi middleware `throttle:5,1` (maksimal 5 percobaan per menit per alamat IP). Teruji menghasilkan HTTP 429 pada percobaan ke-6. | **Sesuai** |
| Validasi Format Token | Divalidasi dengan regex ketat: `preg_match('/^PENG-[0-9A-F]{32}$/', $rawToken)`. | **Sesuai** |
| Pencocokan Hash | Dicocokkan menggunakan hash SHA-256 via `whereNotNull('kode_pengajuan_hash')->where('kode_pengajuan_hash', $hash)`. | **Sesuai** |
| Pesan Kesalahan Generik | Menghasilkan pesan seragam: *"Kode pengajuan tidak ditemukan atau format tidak valid. Silakan periksa kembali kode Anda."* tanpa membedakan apakah format salah atau hash tidak terdaftar. | **Sesuai** |
| Proteksi Anti-IDOR | Sistem tidak menerima atau memproses pencarian berdasarkan ID numerik database. | **Sesuai** |

---

## 6. Hasil Audit Session dan Old Input

File yang diperiksa:
- `app/Http/Controllers/PublicController.php` (baris 168–188)
- `resources/views/public/lacak-pengajuan.blade.php` (baris 49–58)

| Pemeriksaan Anti-Kebocoran | Hasil Verifikasi | Status |
|---|---|:---:|
| Tidak ada `withInput()` | Controller langsung merender view `public.lacak-pengajuan` dengan error generik tanpa memanggil `withInput()`. | **Aman** |
| Tidak ada `back()->withInput()` | Tidak ada pemanggilan redirect `back()->withInput()` saat validasi/pencarian gagal. | **Aman** |
| Tidak ada `old('kode_pelacakan')` | Pada file Blade, atribut input didefinisikan `value=""` tanpa pemanggilan helper `old()`. | **Aman** |
| Form Kembali Bersih | Setelah percobaan pencarian gagal, form input selalu kembali dalam keadaan kosong. | **Aman** |
| Proteksi Session Flash `_old_input` | Token yang salah atau sensitif terbukti tidak masuk ke dalam session `_old_input` (diverifikasi pada test case `test_token_tidak_masuk_old_input`). | **Aman** |

---

## 7. Hasil Audit Keamanan dan Privasi

File yang diperiksa: `resources/views/public/lacak-pengajuan.blade.php`

| Parameter Privasi | Hasil Pemeriksaan Tampilan Publik | Status |
|---|---|:---:|
| Nama Pemohon | Disamarkan secara otomatis via accessor `masked_nama` (contoh: `Ahmad Syahrir` menjadi `Ah*** Sy*****`). | **Terlindungi** |
| Nomor HP Pemohon | Disamarkan secara otomatis via accessor `masked_no_hp` (contoh: `081234567890` menjadi `0812****890`). | **Terlindungi** |
| Alamat Email | Alamat email pemohon **TIDAK DITAMPILKAN** pada view pelacakan publik. | **Terlindungi** |
| Password & Kredensial | Password akun penghuni yang digenerate saat ACC **TIDAK DITAMPILKAN** pada respons HTML publik. | **Terlindungi** |
| Identitas Admin Pemroses | Kolom `diproses_oleh` tidak dikirim dan **TIDAK DITAMPILKAN** ke view. | **Terlindungi** |
| Catatan Internal Admin | Kolom catatan/keterangan pemohon **TIDAK DITAMPILKAN** ke view. | **Terlindungi** |
| Nilai Hash Token | Kolom `kode_pengajuan_hash` **TIDAK DITAMPILKAN** ke view (hanya label bertopeng `PENG-A1B2••••••••`). | **Terlindungi** |
| Isolasi Antar Pemohon | Pencarian hanya mencocokkan record dengan hash tunggal yang tepat. Tidak ada kebocoran data pemohon lain. | **Terlindungi** |

---

## 8. Hasil Pemeriksaan Status dan Tanggal Pemrosesan (`diproses_at`)

File yang diperiksa:
- `database/migrations/2025_01_01_000003_create_pengajuan_table.php` (baris 22)
- `app/Http/Controllers/PengajuanController.php` (baris 167 dan 203)
- `resources/views/public/lacak-pengajuan.blade.php` (baris 195–202)

| Kriteria | Temuan & Hasil Verifikasi | Status |
|---|---|:---:|
| Ketersediaan Kolom | Kolom `diproses_at` bertipe `timestamp nullable` telah tersedia secara resmi pada skema tabel `pengajuan`. | **Sesuai** |
| Pembaruan saat ACC | Pada method `acc()`, kolom `diproses_at` diperbarui secara atomik: `'diproses_at' => now()`. | **Sesuai** |
| Pembaruan saat Tolak | Pada method `tolak()`, kolom `diproses_at` diperbarui secara atomik: `'diproses_at' => now()`. | **Sesuai** |
| Penggunaan di View | View `public.lacak-pengajuan` mengecek `@if($pengajuan->diproses_at)` dan merender `diproses_at` (bukan `updated_at`). | **Sesuai** |
| Ketahanan Token saat Status Berubah | Token pelacakan yang sama tetap valid dan bekerja normal setelah status berubah dari `menunggu` menjadi `disetujui` atau `ditolak`. | **Sesuai** |
| Integritas Transaksi ACC | Seluruh alur transaksi atomik pembuatan User (role penghuni), data Penghuni, kontrak Sewa aktif, dan update status kamar menjadi `terisi` tetap utuh 100%. | **Sesuai** |

---

## 9. Hasil Pemeriksaan Test

### A. Pengujian Fitur Pelacakan (24 Skenario Baru)
File: `tests/Feature/Public/PublicLacakPengajuanTest.php`
Hasil: **24 passed / 24 tests (77 assertions) — 100% Lulus**

Seluruh skenario menguji logika fungsional riil:
1. `test_pengajuan_baru_menghasilkan_token`: Verifikasi flash session token saat submit formulir.
2. `test_token_memiliki_format_yang_benar`: Regex `^PENG-[0-9A-F]{32}$`.
3. `test_token_memiliki_panjang_entropi_128_bit`: 16 byte heksadesimal murni.
4. `test_token_asli_tidak_tersimpan_di_database`: Database missing plaintext token.
5. `test_hash_sha256_tersimpan_dengan_benar`: Hash 64-karakter SHA-256 cocok.
6. `test_hash_dapat_digunakan_untuk_mencari_pengajuan`: Pencarian sukses status menunggu.
7. `test_pengunjung_dapat_melacak_tanpa_login`: Tamu publik dapat mengakses form dan hasil.
8. `test_kode_salah_tidak_membuka_informasi_pengajuan`: Kode salah ditolak dengan pesan generik.
9. `test_id_numerik_tidak_dapat_digunakan_sebagai_kode`: Anti-IDOR bekerja.
10. `test_token_tidak_masuk_url`: Request GET tidak mengeksekusi pencarian token.
11. `test_token_tidak_masuk_old_input`: Session `_old_input` bersih dari token saat gagal.
12. `test_token_tidak_ditampilkan_kembali_setelah_pencarian_gagal`: Atribut `value` form tetap kosong.
13. `test_data_pemohon_disamarkan`: Masking nama dan no HP terverifikasi.
14. `test_catatan_internal_admin_tidak_ditampilkan`: Catatan internal tidak bocor.
15. `test_password_akun_penghuni_tidak_bocor_setelah_acc`: Password sementara tidak ada di respons publik.
16. `test_status_menunggu_tampil_benar`: Status dan badge menunggu tampil tepat.
17. `test_status_berubah_setelah_acc`: Status berubah menjadi disetujui.
18. `test_status_berubah_setelah_penolakan`: Status berubah menjadi ditolak.
19. `test_token_tetap_berlaku_setelah_status_berubah`: Token konsisten lintas perubahan status.
20. `test_rate_limiting_bekerja`: Pembatasan 5 req/menit menghasilkan HTTP 429 pada request ke-6.
21. `test_pengajuan_lama_tanpa_hash_tetap_dapat_diproses_admin`: Data lama (`NULL`) bisa di-ACC.
22. `test_pengajuan_lama_tanpa_hash_tidak_menyebabkan_error`: Pencarian data lama tidak crash.
23. `test_alur_acc_lama_tetap_berjalan`: User, Penghuni, Sewa, Kamar terisi terbentuk normal.
24. `test_alur_penolakan_lama_tetap_berjalan`: Status ditolak, kamar tetap tersedia.

### B. Pengujian Regresi Keseluruhan Aplikasi
Perintah: `php artisan test`
Hasil eksekusi:
```json
{
  "tool": "phpunit",
  "result": "passed",
  "tests": 261,
  "passed": 261,
  "assertions": 1030,
  "duration_ms": 75496
}
```
Seluruh 261 test suite lulus tanpa kegagalan (0 failed, 0 errors).

---

## 10. Daftar File yang Diperiksa

1. `database/migrations/2026_11_12_000001_add_kode_pengajuan_hash_to_pengajuan_table.php`
2. `database/migrations/2025_01_01_000003_create_pengajuan_table.php`
3. `app/Models/Pengajuan.php`
4. `app/Http/Controllers/PublicController.php`
5. `app/Http/Controllers/PengajuanController.php`
6. `routes/web.php`
7. `resources/views/layouts/public.blade.php`
8. `resources/views/public/pengajuan.blade.php`
9. `resources/views/public/lacak-pengajuan.blade.php`
10. `resources/views/pengajuan/index.blade.php`
11. `phpunit.xml`
12. `tests/Feature/Public/PublicLacakPengajuanTest.php`
13. `tests/Feature/Public/CalonPenghuniTest.php`
14. `tests/Feature/Admin/AdminPengajuanTest.php`
15. `TAHAP-6-RENCANA.md`
16. `TAHAP-6-IMPLEMENTASI.md`

---

## 11. Temuan Masalah

**NILAI: ZERO DEFECT (TIDAK ADA MASALAH)**
Tidak ditemukan celah keamanan, regresi alur ACC/penolakan, kebocoran data privasi, atau kesalahan teknis pada implementasi Tahap 6.

---

## 12. Rekomendasi Pengujian Manual (Browser)

1. **Pengiriman Pengajuan:**
   - Buka formulir di `http://localhost:8000/ajukan-sewa`.
   - Pilih salah satu kamar yang berstatus tersedia, isi formulir, lalu kirim.
   - Pastikan layar sukses menampilkan kartu kode pelacakan berformat `PENG-XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX`.
   - Klik tombol **"Salin Kode"** dan pastikan teks berubah menjadi `Tersalin!`.
2. **Uji Refresh Session:**
   - Lakukan refresh halaman di browser (`F5`).
   - Pastikan kartu kode pelacakan telah hilang dan formulir kembali ke keadaan awal (membuktikan sifat *one-time display*).
3. **Pencarian Kode Valid:**
   - Klik menu navbar **"Lacak Pengajuan"** (`http://localhost:8000/lacak-pengajuan`).
   - Tempelkan kode yang telah disalin ke input teks, klik tombol **"Periksa Status Pengajuan"**.
   - Pastikan nomor kamar, tipe kamar, tarif sewa, dan badge kuning `🟡 Menunggu Peninjauan Admin` muncul dengan benar.
   - Periksa bahwa nama dan nomor HP pemohon telah disamarkan.
4. **Uji Perubahan Status via Admin (ACC / Tolak):**
   - Buka sesi browser lain (atau jendela incognito), login sebagai Admin, buka menu `Pengajuan`.
   - Klik tombol **ACC** pada pengajuan tersebut.
   - Kembali ke tab pelacakan pemohon, masukkan kembali kode pelacakan yang sama.
   - Pastikan badge status berganti secara dinamis menjadi `🟢 Pengajuan Disetujui` dan waktu pemrosesan tercatat dengan benar.
5. **Uji Kode Salah & Form Kosong:**
   - Masukkan kode acak fiktif `PENG-00001111222233334444555566667777`.
   - Klik **"Periksa Status Pengajuan"**.
   - Pastikan muncul pesan error merah ramah bahwa kode tidak ditemukan, dan **input formulir kembali kosong** tanpa meninggalkan teks yang salah.
6. **Uji Responsivitas Layar:**
   - Buka Developer Tools (`F12`) pada mode ponsel ($\approx 375\text{px}$).
   - Pastikan seluruh tabel, kartu status, dan tombol aksi tertata rapi tanpa horizontal scroll.
