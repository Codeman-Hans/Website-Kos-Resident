# LAPORAN AUDIT TAHAP 2: ALUR AKUN CALON PENGHUNI SETELAH ACC ADMIN
**Proyek:** `C:\xampp\htdocs\db_sewakos`  
**Dokumen Acuan:** `RENCANA.md`, `AUDIT_FINAL02.md`, `AUDIT_INVENTARIS_FITUR.md`  
**Checkpoint:** `85167bb`  
**Waktu Audit:** 5 November 2026  
**Sifat Pemeriksaan:** Read-Only Audit (Tanpa perubahan kode, database, skema migrasi, atau konfigurasi)

---

## 1. ALUR AKTUAL BERDASARKAN KODE SISTEM

Saat ini, siklus pembuatan akun calon penghuni hingga login berjalan sebagai berikut:

```mermaid
sequenceDiagram
    autonumber
    actor Calon as Calon Penghuni
    actor Admin as Pengelola (Admin)
    participant Web as Sistem Web (Public & Admin)
    participant DB as Database (MySQL/SQLite)
    
    Calon->>Web: Buka /ajukan-sewa & submit data (nama, no_hp, email opsional, rencana_masuk)
    Web->>DB: INSERT into pengajuan (status: 'menunggu')
    Web-->>Calon: Alert sukses: "Pengajuan berhasil dikirim... segera menghubungi"
    
    Note over Admin,Web: Pemeriksaan Pengajuan di Halaman Admin
    Admin->>Web: Klik tombol ACC pada baris pengajuan (/pengajuan/{id}/acc)
    activate Web
    Web->>DB: DB::transaction dimulai & lockForUpdate (pengajuan & kamar)
    Note over Web: Cek email: $email = $p->email ?: $p->no_hp . '@koskos.com'
    Note over Web: Generate password acak 8 karakter: Str::random(8)
    Web->>DB: INSERT users (role: 'penghuni', force_change_password: true)
    Web->>DB: INSERT penghuni (nik: 'BELUM-ISI-{id}', user_id)
    Web->>DB: INSERT sewa (status_sewa: 'aktif', kamar_id, penghuni_id)
    Web->>DB: UPDATE kamar (status_kamar: 'terisi')
    Web->>DB: UPDATE pengajuan (status_pengajuan: 'disetujui')
    DB-->>Web: Commit Transaksi
    deactivate Web
    
    Web-->>Admin: Flash message sukses (Berisi email & password sementara acak)
    
    Note over Admin,Calon: Titik Kritis Komunikasi Manual
    Admin-->>Calon: MANUAL: Admin menyalin kredensial dari layar dan mengirim via WA pribadi
    
    Calon->>Web: Login di /login dengan email & password sementara
    activate Web
    Web->>DB: Autentikasi user & load session
    Note over Web: Middleware force.change mendeteksi force_change_password == true
    Web-->>Calon: Redirect paksa ke /ganti-password
    deactivate Web
    
    Calon->>Web: Masukkan password lama + buat password baru (min 8 karakter)
    Web->>DB: UPDATE users (password: Hash, force_change_password: false)
    Web-->>Calon: Redirect ke Dashboard Penghuni (Akses penuh portal)
```

---

## 2. FILE DAN FUNGSI YANG TERLIBAT

1. **`app/Http/Requests/PengajuanPublicRequest.php`**
   - Aturan validasi input: `email` bersifat `nullable`, `string`, `lowercase`, `email`, `max:255`, `unique:users,email`.
2. **`app/Models/Pengajuan.php` & `database/migrations/2025_01_01_000003_create_pengajuan_table.php`**
   - Kolom `email` di tabel `pengajuan` bersifat `nullable`.
3. **`app/Http/Controllers/PengajuanController.php` (Fungsi `acc()`)**
   - Menjalankan `DB::transaction()` atomik dengan `lockForUpdate`.
   - Logika penentuan email: `$email = $p->email ?: $p->no_hp . '@koskos.com';`.
   - Logika pembuatan password: `$passwordSementara = Str::random(8);`.
   - Insert ke tabel `users`, `penghuni`, `sewa`, dan update `kamar`.
   - Menyimpan flash message yang memuat email dan password sementara ke sesi admin.
4. **`app/Http/Middleware/EnsurePasswordChanged.php` (`force.change`)**
   - Mencegah akses ke semua route aplikasi jika `force_change_password = true`, kecuali route `password.change`, `password.change.store`, dan `logout`.
5. **`app/Http/Controllers/Auth/GantiPasswordController.php`**
   - Memvalidasi password saat ini (`current_password`), validasi kecocokan password baru, memastikan tidak sama dengan password lama, lalu mengeset `force_change_password = false`.
6. **`app/Http/Controllers/Auth/PasswordResetLinkController.php` & `NewPasswordController.php`**
   - Menggunakan broker bawaan Laravel `Password::sendResetLink()` dan tabel `password_reset_tokens`.
7. **`config/mail.php` & `config/payment.php`**
   - `config/mail.php`: default mailer `env('MAIL_MAILER', 'log')`.
   - `config/payment.php`: memuat `admin_whatsapp` untuk tombol kontak ke admin kos.

---

## 3. MASALAH DAN TITIK LEMAH YANG DITEMUKAN

Berdasarkan penelusuran kode, terdapat 5 titik lemah utama pada alur saat ini:

1. **Email Tiruan / Fiktif (`{no_hp}@koskos.com`):**  
   Jika calon tidak mengisi email, sistem membuat akun dengan email dummy berbasis nomor HP. Calon penghuni tidak akan pernah bisa menggunakan fitur *Forgot Password* / Reset Password mandiri karena email tersebut tidak nyata.
2. **Kredensial Hanya Tampil Sekali (*Ephemeral Flash Message*):**  
   Password sementara di-generate acak dan langsung di-hash ke database. Nilai aslinya (*plaintext*) hanya dikembalikan ke session flash message halaman `pengajuan.index`. Jika Admin tidak sengaja me-refresh halaman, menutup tab, atau berpindah menu sebelum menyalin password tersebut, **password sementara hilang selamanya** dan Admin tidak dapat melihatnya lagi.
3. **Tidak Ada Fitur Reset Password oleh Admin di Menu Penghuni:**  
   Jika password sementara hilang seperti pada poin 2, controller `PenghuniController` saat ini **tidak memiliki** tombol/fungsi untuk mereset password akun penghuni. Admin harus masuk langsung ke database atau menjalankan perintah CLI `tinker` untuk meresetnya.
4. **Risiko Benturan Domain / Validitas Email:**  
   Domain `@koskos.com` adalah domain statis fiktif. Jika ada calon penghuni yang nomor HP-nya didaftarkan ulang atau nomor HP dimasukkan dengan format spasi/tanda hubung yang lolos sanitasi, dapat memicu kebingungan format login bagi pengguna.
5. **Penyampaian Password Plaintext via Chat WhatsApp:**  
   Jika Admin menyalin password dari flash message lalu mengirimkannya ke chat WhatsApp calon penghuni, kredensial tersebut berada dalam bentuk teks terbuka (*plaintext*) di riwayat chat HP Admin maupun calon penghuni, rentan dibaca pihak ketiga atau salah kirim.

---

## 4. JAWABAN 12 PERTANYAAN AUDIT

### 1. Jika calon penghuni tidak mengisi email, dari mana sistem mengambil email akun login?
**Jawaban:**  
Sistem mengambilnya secara otomatis dari kolom `no_hp` yang digabungkan dengan domain `@koskos.com` (baris 125 `PengajuanController.php`):  
`$email = $p->email ?: $p->no_hp . '@koskos.com';`

### 2. Apakah sistem menolak ACC jika email kosong atau menggunakan email placeholder?
**Jawaban:**  
**Tidak menolak.** Sistem tetap menerima dan melanjutkan proses ACC menggunakan email placeholder tersebut. ACC hanya ditolak jika string `$email` hasil generate tersebut kebetulan sudah terdaftar di tabel `users`.

### 3. Apakah email login dapat berbenturan dengan email pengguna lain?
**Jawaban:**  
Kode memiliki pengecekan `User::where('email', $email)->exists()`. Jika bentrok, transaksi dibatalkan dengan pesan: *"Email {$email} sudah digunakan oleh akun lain. Ubah email pada pengajuan ini terlebih dahulu."*  
Namun, jika nomor HP calon sama dengan pengguna lama yang pernah mendaftar dengan email placeholder, ACC akan gagal dan Admin harus mengedit pengajuan secara manual.

### 4. Bagaimana password sementara dibuat dan disimpan?
**Jawaban:**  
Password sementara dibuat menggunakan `Str::random(8)` (8 karakter alfanumerik acak). Nilai aslinya langsung di-hash menggunakan `Hash::make($passwordSementara)` (Bcrypt) dan disimpan di kolom `password` tabel `users`. Plaintext password tidak pernah disimpan di database.

### 5. Apakah password sementara aman jika ditampilkan di flash message?
**Jawaban:**  
Dari sudut pandang database, aman karena tidak disimpan plaintext. Namun dari alur operasional:
- **Rentan:** Tampil di layar monitor Admin (bisa terlihat orang lain di sekitar).
- **Rapuh:** Hanya tersimpan di session satu kali request (*flash data*). Jika Admin menutup peramban, kredensial lenyap.

### 6. Apakah Admin dapat mendapatkan kembali akses akun jika flash message sudah hilang?
**Jawaban:**  
**Tidak bisa.** Karena password di-hash secara satu arah (*one-way hash*) dan tidak disimpan di database, Admin tidak memiliki cara apa pun dari antarmuka web untuk melihat kembali password sementara tersebut.

### 7. Apakah sudah ada fitur reset password Admin untuk Penghuni?
**Jawaban:**  
**Belum ada.** Pada `PenghuniController`, hanya terdapat fitur CRUD standar biodata (`nama_lengkap`, `nik`, `no_hp`, `alamat_asal`, `kontak_darurat`). Tidak ada fungsi untuk Admin men-generate password baru atau mereset password akun User milik penghuni.

### 8. Apakah sudah ada mekanisme aktivasi akun menggunakan token yang punya masa berlaku?
**Jawaban:**  
**Belum ada untuk aktivasi awal.** Sistem Laravel memiliki tabel `password_reset_tokens` (bawaan Breeze untuk lupa password), tetapi saat ini alur ACC langsung membuat user berstatus aktif (`is_active = true`) dengan password acak, tanpa membuat token aktivasi khusus calon penghuni.

### 9. Apakah ada pengiriman email atau WhatsApp otomatis?
**Jawaban:**  
**Tidak ada sama sekali.** Tidak ditemukan pemanggilan `Mail::to()`, Notification, maupun integrasi WhatsApp API gateway pihak ketiga di seluruh kode aplikasi.

### 10. Apakah tombol WhatsApp saat ini hanya membuka chat atau mengirim pesan?
**Jawaban:**  
Tombol WhatsApp yang ada saat ini (hanya ada di navbar Penghuni `layouts/main.blade.php`) **hanya membuka chat kosong** via tautan browser: `https://wa.me/{nomor}`. Tidak ada template pesan teks otomatis (`?text=...`) dan tidak mengirim pesan secara otomatis dari server.

### 11. Bagaimana menangani kegagalan pengiriman notifikasi setelah transaksi ACC berhasil?
**Jawaban:**  
Karena saat ini pengiriman notifikasi dilakukan **100% manual oleh Admin**, tidak ada kegagalan teknis server. Namun jika nantinya ditambahkan notifikasi otomatis:
- Notifikasi **wajib dijalankan di luar transaksi database** `DB::transaction()` (atau via Laravel Queues). Jika email/WA gagal terkirim, data akun dan sewa di database tidak boleh ikut rusak/rollback.
- Sistem harus mencatat status pengiriman dan menyediakan tombol kirim ulang (*resend*) manual bagi Admin.

### 12. Apakah semua proses dapat berjalan pada hosting, bukan hanya localhost?
**Jawaban:**  
- **Alur saat ini:** Berjalan baik di shared hosting maupun VPS tanpa konfigurasi server khusus karena semuanya berbasis HTTP request dan database internal.
- **Jika memakai email:** Hosting memerlukan kredensial SMTP aktif (misal Google Workspace, cPanel Webmail, Mailgun, atau Resend). Port SMTP (465/587) tidak boleh diblokir oleh provider hosting.
- **Jika memakai WhatsApp otomatis:** Memerlukan langganan WhatsApp Business Cloud API atau API Gateway pihak ketiga (Fonnte, Wablas, dll) yang memerlukan biaya langganan bulanan dan webhook.

---

## 5. PERBANDINGAN TIGA ALTERNATIF SOLUSI

| Aspek | Alternatif 1: WhatsApp Assisted (Manual Admin) | Alternatif 2: Full Email Activation (Token) | Alternatif 3: Kombinasi (Email Token + WA Direct Link) |
|---|---|---|---|
| **Konsep Utama** | Email tetap opsional. Admin menekan tombol *"Kirim Kredensial via WA"* setelah ACC. Link membuka WhatsApp Web/App dengan teks draft siap kirim. | Email diwajibkan. Sistem membuat token aktivasi berbatas waktu (misal 24 jam) dan mengirim link set password via SMTP. | Email diwajibkan. Sistem membuat token aktivasi. Link aktivasi dikirim via Email, DAN di layar Admin muncul tombol klik WA dengan draf pesan berisi link aktivasi. |
| **Keamanan Kredensial** | Sedang. Password dikirim via WA, namun wajib ganti saat pertama login. | Sangat Tinggi. Tidak ada password dikirim via chat; calon membuat password sendiri lewat token acak berbatas waktu. | Sangat Tinggi. Token aktivasi berbatas waktu. Calon bisa aktivasi via email atau tautan yang dikirimkan Admin via WA. |
| **Ketergantungan Infrastruktur Hosting** | **Nol / Mandiri**. Tidak butuh SMTP hosting atau saldo API WA. | **Tinggi**. Membutuhkan server SMTP hosting yang andal. Jika SMTP down, aktivasi macet. | **Fleksibel / Tinggi**. Jika SMTP hosting bermasalah, Admin tetap bisa membagikan link aktivasi via WhatsApp manual. |
| **Biaya Tambahan** | **Rp 0** (Gratis selamanya). | Biaya domain/email hosting standar (biasanya sudah include di cPanel). | Biaya domain/email hosting standar (biasanya include di cPanel). |
| **Dampak Calon Penghuni Tanpa Email** | Tetap bisa mendaftar (cukup nomor HP/WA). | **Tidak bisa mendaftar** (email wajib diisi). | **Tidak bisa mendaftar** (email wajib diisi). |
| **Kebutuhan Perubahan Database** | Minim / Tidak ada (cukup tambahkan tombol reset password di admin). | Memerlukan tabel token aktivasi atau memanfaatkan `password_reset_tokens`. | Memerlukan tabel token aktivasi atau memanfaatkan `password_reset_tokens`. |
| **Tingkat Kerumitan Implementasi** | **Sangat Sederhana & Praktis**. | Menengah (Mail layout, Queue, Handling Expired). | Menengah (Mail layout + Action Button WA). |

---

## 6. REKOMENDASI SOLUSI TERBAIK

Untuk skala aplikasi manajemen satu kos-kosan dengan target deployment di web hosting, solusi yang **paling realistis, aman, dan minim friksi** adalah:

### **REKOMENDASI: Alternatif 1 Plus (WhatsApp Assisted + Reset Password Admin + Wajib Ganti Password)**

> **Mengapa Alternatif 1 Plus paling tepat saat ini?**
> 1. Mayoritas calon anak kos di Indonesia berkomunikasi aktif via **WhatsApp**, bukan memeriksa email secara rutin.
> 2. Banyak calon anak kos enggan mengisi email atau memasukkan email yang tidak aktif/salah ketik saat mengajukan sewa.
> 3. Menghindari ketergantungan fatal pada server SMTP hosting (yang sering masuk folder spam atau gagal kirim pada shared hosting murah).
> 4. Mengatasi kelemahan flash message yang hilang selamanya dengan menyediakan **Tombol Kirim/Reset Password ke WhatsApp** di panel Admin.
> 5. Aspek keamanan tetap terjamin karena arsitektur `force_change_password` memaksa penghuni membuat password baru begitu berhasil masuk pertama kali.

---

## 7. RANCANGAN ALUR BARU JIKA DISETUJUI

```mermaid
flowchart TD
    A[Calon Isi Form Pengajuan] --> B[Admin Tinjau di /pengajuan]
    B -->|Admin Klik ACC| C[Transaksi Database Atomik]
    C --> D[Generate Password Acak 8 Karakter]
    C --> E[User, Penghuni, Sewa Dibuat; Kamar 'terisi']
    C --> F[Simpan Kredensial Sementara di Session / Kolom Riwayat]
    
    F --> G[Halaman Pengajuan Menampilkan Modal / Tombol Khusus]
    G --> H[Tombol: 'Kirim Akun via WhatsApp']
    H -->|Admin Klik| I[Buka WhatsApp Web / App dengan Pesan Terformat Otomatis]
    
    subgraph Pesan WhatsApp Otomatis
        J["Halo Kak [Nama], pengajuan sewa Kamar [Nomor] telah DISETUJUI!
        Silakan login ke portal kos:
        URL: https://domain-kos.com/login
        Email/ID: [email_atau_no_hp]
        Password Sementara: [password_acak]
        *Demi keamanan, Anda wajib mengganti password saat pertama login.*"]
    end
    
    I -.-> J
    
    subgraph Pengaman Jika Password Hilang / Lupa
        K[Menu Admin: Data Penghuni] --> L[Tombol 'Reset & Kirim Password Baru via WA']
        L --> M[Admin bisa kapan saja mereset akun penghuni jika belum berhasil login]
    end
```

---

## 8. DAFTAR FILE YANG PERLU DIUBAH JIKA DIIMPLEMENTASIKAN

Jika rekomendasi di atas disetujui untuk dikerjakan, file yang akan disesuaikan:

1. **`app/Http/Controllers/PengajuanController.php`**
   - Menambahkan helper generator tautan WhatsApp `https://wa.me/{no_hp}?text={pesan_encoded}` pada saat pengajuan disetujui.
2. **`resources/views/pengajuan/index.blade.php`**
   - Menambahkan tombol aksi cepat / modal dialog konfirmasi WhatsApp setelah tombol ACC ditekan, sehingga Admin tidak perlu mengetik manual.
3. **`app/Http/Controllers/PenghuniController.php`**
   - Menambahkan method `resetPassword(Penghuni $penghuni)` untuk Admin.
   - Method ini mengenerate password acak baru, mengeset `force_change_password = true`, dan mengembalikan tautan kirim password baru via WhatsApp.
4. **`resources/views/penghuni/index.blade.php`**
   - Menambahkan tombol dropdown / aksi *"Reset Password"* pada tabel daftar penghuni.
5. **`routes/web.php`**
   - Menambahkan satu route aman khusus Admin: `POST /penghuni/{penghuni}/reset-password`.

---

## 9. KEBUTUHAN KONFIGURASI HOSTING

| Kebutuhan | Spesifikasi | Keterangan |
|---|---|---|
| **Web Server / PHP** | PHP >= 8.2, ekstensi BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML | Standar di seluruh cPanel / VPS hosting Laravel. |
| **Konfigurasi URL (.env)** | `APP_URL=https://nama-domain-kos.com` | Wajib diisi URL domain asli agar tautan login pada pesan WhatsApp mengarah ke domain hosting yang benar. |
| **Konfigurasi WhatsApp** | Tidak butuh API gateway berbayar | Bekerja menggunakan skema URL browser standar (`https://wa.me/...`). |
| **Konfigurasi Mail (Opsional)** | SMTP (Google Workspace, Mailtrap, atau cPanel) | Hanya diperlukan jika di masa depan ingin mengaktifkan fitur lupa password mandiri via email. |

---

## 10. KEBUTUHAN PERUBAHAN DATABASE / MIGRATION

- **Apakah butuh migration baru?**  
  **TIDAK BUTUH.** Struktur tabel `users` saat ini sudah memiliki kolom `force_change_password` (boolean), `password` (varchar), `email` (varchar), dan `is_active` (boolean).  
  Seluruh kebutuhan alur aktivasi dan reset password dapat menggunakan skema tabel yang sudah ada tanpa perlu menjalankan `php artisan migrate`.

---

## 11. RISIKO KEAMANAN DAN CARA MENGATASINYA

| Risiko | Dampak | Mitigasi / Solusi yang Diterapkan |
|---|---|---|
| **Penyadapan Pesan WhatsApp** | Pihak lain membaca password sementara di chat WA. | **Mitigasi Aktif:** Sistem langsung memaksa ganti password di request HTTP pertama via middleware `EnsurePasswordChanged`. Password sementara yang ada di chat WA otomatis hangus dan tidak bisa dipakai lagi setelah aktivasi. |
| **Brute Force Login** | Pihak tak dikenal menebak password acak. | **Mitigasi Aktif:** Password dibuat dengan entropi `Str::random(8)` (kombinasi huruf besar, kecil, angka) + rate limiting login bawaan Laravel (`5 attempts / minute`). |
| **Penyalahgunaan Akun oleh Admin Nakal** | Admin mereset password penghuni tanpa izin. | **Mitigasi:** Akses reset password dibatasi middleware `role:admin`. Riwayat log atau notifikasi dapat ditambahkan jika diperlukan audit trail. |
| **Penghuni Lupa Password Setelah Ganti** | Penghuni tidak bisa masuk lagi. | **Mitigasi:** Admin memiliki tombol *"Reset Password"* resmi di menu Penghuni untuk menerbitkan kembali password acak baru yang wajib diganti ulang. |

---

## KESIMPULAN

Alur yang ada saat ini secara logika database dan keamanan hashing sudah **benar dan atomik**, namun memiliki celah kelemahan pada **interaksi manusia** (kredensial mudah hilang dari flash message dan tidak ada cara reset bagi Admin).

Dengan menerapkan **Alternatif 1 Plus (WhatsApp Assisted + Fitur Reset Password Admin)**, aplikasi kos ini akan menjadi:
1. **Sangat praktis untuk Admin** (cukup 1 klik untuk kirim akun via WA).
2. **Nyaman untuk calon anak kos** (menerima petunjuk login langsung di WhatsApp tanpa repot cek email).
3. **100% Siap Hosting** tanpa biaya tambahan dan tanpa risiko kegagalan server SMTP.
4. **Tetap aman** berkat mekanisme paksa ganti password saat login pertama kali.

---
*Laporan ini disimpan di workspace sebagai referensi resmi TAHAP 2 sebelum dilakukan tindakan pengkodean.*
