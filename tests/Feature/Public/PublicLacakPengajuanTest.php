<?php

namespace Tests\Feature\Public;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLacakPengajuanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 1. Pengajuan baru menghasilkan token pelacakan di session flash.
     */
    public function test_pengajuan_baru_menghasilkan_token(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Dewi Lestari',
            'no_hp'      => '081234567890',
        ]);

        $response->assertRedirect(route('public.pengajuan.form'));
        $response->assertSessionHas('kode_pelacakan');
        $this->assertNotEmpty(session('kode_pelacakan'));
    }

    /**
     * 2. Token memiliki format yang benar: PENG- diikuti 32 karakter hexadecimal kapital.
     */
    public function test_token_memiliki_format_yang_benar(): void
    {
        $token = Pengajuan::generateToken();

        $this->assertMatchesRegularExpression('/^PENG-[0-9A-F]{32}$/', $token);
    }

    /**
     * 3. Token memiliki panjang entropi minimal 128 bit (16 bytes = 32 karakter hex).
     */
    public function test_token_memiliki_panjang_entropi_128_bit(): void
    {
        $token = Pengajuan::generateToken();
        $hexPart = substr($token, 5); // buang 'PENG-'

        $this->assertSame(32, strlen($hexPart));
        $this->assertSame(16, strlen(hex2bin($hexPart)));
    }

    /**
     * 4. Token asli tidak tersimpan di database dalam bentuk plaintext.
     */
    public function test_token_asli_tidak_tersimpan_di_database(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Rian Kurnia',
            'no_hp'      => '081234567890',
        ]);

        $tokenAsli = session('kode_pelacakan');
        $pengajuan = Pengajuan::first();

        $this->assertNotNull($pengajuan);
        $this->assertNotEquals($tokenAsli, $pengajuan->kode_pengajuan_hash);
        $this->assertDatabaseMissing('pengajuan', [
            'kode_pengajuan_hash' => $tokenAsli,
        ]);
    }

    /**
     * 5. Hash SHA-256 tersimpan dengan benar di kolom kode_pengajuan_hash.
     */
    public function test_hash_sha256_tersimpan_dengan_benar(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Bambang Sudirman',
            'no_hp'      => '081234567890',
        ]);

        $tokenAsli = session('kode_pelacakan');
        $pengajuan = Pengajuan::first();

        $expectedHash = hash('sha256', strtoupper(trim($tokenAsli)));
        $this->assertSame($expectedHash, $pengajuan->kode_pengajuan_hash);
        $this->assertSame(64, strlen($pengajuan->kode_pengajuan_hash));
    }

    /**
     * 6. Hash dapat digunakan untuk mencari data pengajuan.
     */
    public function test_hash_dapat_digunakan_untuk_mencari_pengajuan(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'KM-601',
            'status_kamar' => 'tersedia',
        ]);

        $token = Pengajuan::generateToken();
        $hash  = Pengajuan::hashToken($token);

        Pengajuan::create([
            'kode_pengajuan_hash' => $hash,
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Doni Permana',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $response->assertStatus(200);
        $response->assertSee('KM-601');
        $response->assertSee('Menunggu Peninjauan Admin');
    }

    /**
     * 7. Pengunjung dapat melacak pengajuan tanpa login.
     */
    public function test_pengunjung_dapat_melacak_tanpa_login(): void
    {
        // 1. Akses form GET
        $resForm = $this->get(route('public.pengajuan.lacak'));
        $resForm->assertStatus(200);
        $resForm->assertSee('Lacak Status Pengajuan Sewa');

        // 2. Akses pencarian POST
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Tamu Publik',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $resPost = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);
        $resPost->assertStatus(200);
    }

    /**
     * 8. Kode salah tidak membuka informasi pengajuan dan menampilkan pesan generik.
     */
    public function test_kode_salah_tidak_membuka_informasi_pengajuan(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'RAHASIA-99']);
        $token = Pengajuan::generateToken();

        Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Target Rahasia',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $kodePalsu = 'PENG-00000000000000000000000000000000';
        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $kodePalsu,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Kode pengajuan tidak ditemukan atau format tidak valid');
        $response->assertDontSee('RAHASIA-99');
        $response->assertDontSee('Target Rahasia');
    }

    /**
     * 9. ID numerik tidak dapat digunakan sebagai kode pencarian.
     */
    public function test_id_numerik_tidak_dapat_digunakan_sebagai_kode(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'ROOM-ID-CHECK']);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Uji ID Numerik',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        // Coba kirim ID database (misal: '1')
        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => (string) $pengajuan->id,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Kode pengajuan tidak ditemukan atau format tidak valid');
        $response->assertDontSee('ROOM-ID-CHECK');
    }

    /**
     * 10. Token tidak dapat diproses melalui query string GET untuk mencegah kebocoran URL.
     */
    public function test_token_tidak_masuk_url(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'GET-URL-LEAK']);
        $token = Pengajuan::generateToken();

        Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Uji GET URL',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        // Kirim via GET query parameter
        $response = $this->get(route('public.pengajuan.lacak', ['kode_pelacakan' => $token]));

        $response->assertStatus(200);
        // Halaman GET hanya menampilkan form kosong, tidak mengeksekusi pencarian
        $response->assertDontSee('GET-URL-LEAK');
    }

    /**
     * 11. Token tidak masuk old input saat pencarian gagal.
     */
    public function test_token_tidak_masuk_old_input(): void
    {
        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => 'PENG-11112222333344445555666677778888',
        ]);

        $response->assertStatus(200);
        $response->assertSessionMissing('_old_input.kode_pelacakan');
    }

    /**
     * 12. Token tidak ditampilkan kembali pada nilai formulir setelah pencarian gagal.
     */
    public function test_token_tidak_ditampilkan_kembali_setelah_pencarian_gagal(): void
    {
        $kodeSalah = 'PENG-ABCDEF1234567890ABCDEF1234567890';

        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $kodeSalah,
        ]);

        $response->assertStatus(200);
        // Form input harus kosong, tidak memantulkan nilai yang salah
        $response->assertDontSee('value="' . $kodeSalah . '"', false);
        $response->assertSee('value=""', false);
    }

    /**
     * 13. Data pemohon (nama dan nomor HP) disamarkan untuk perlindungan privasi.
     */
    public function test_data_pemohon_disamarkan(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Ahmad Syahrir',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $response->assertStatus(200);
        // Nama lengkap dan no HP lengkap tidak boleh tampak
        $response->assertDontSee('Ahmad Syahrir');
        $response->assertDontSee('081234567890');
        // Versi masked harus tampak
        $response->assertSee('Ah*** Sy*****');
        $response->assertSee('0812****890');
    }

    /**
     * 14. Catatan internal admin dan identitas admin tidak ditampilkan di publik.
     */
    public function test_catatan_internal_admin_tidak_ditampilkan(): void
    {
        $admin = User::factory()->create([
            'nama' => 'Admin Rahasia Negara',
            'role' => 'admin',
        ]);

        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Sari Melati',
            'no_hp'               => '081234567890',
            'keterangan'          => 'Catatan Khusus Bersifat Privat',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'disetujui',
            'diproses_oleh'       => $admin->id,
            'diproses_at'         => now(),
        ]);

        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $response->assertStatus(200);
        $response->assertDontSee('Admin Rahasia Negara');
        $response->assertDontSee('Catatan Khusus Bersifat Privat');
    }

    /**
     * 15. Password akun penghuni tidak bocor ke halaman pelacakan setelah ACC.
     */
    public function test_password_akun_penghuni_tidak_bocor_setelah_acc(): void
    {
        $admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $kamar = Kamar::factory()->create([
            'status_kamar'    => 'tersedia',
            'harga_per_bulan' => 1000000,
        ]);

        $token = Pengajuan::generateToken();

        $pengajuan = Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Faisal Akbar',
            'no_hp'               => '081234567890',
            'email'               => 'faisal@example.com',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        // Admin melakukan ACC
        $resAcc = $this->actingAs($admin)->post(route('pengajuan.acc', $pengajuan->id));
        $resAcc->assertRedirect(route('pengajuan.index'));
        $akunBaru = session('akun_baru');
        $passwordSementara = $akunBaru['password'];

        // Tamu melacak status pengajuan yang telah di-ACC
        $resLacak = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $resLacak->assertStatus(200);
        $resLacak->assertSee('Pengajuan Disetujui');
        // Password akun TIDAK BOLEH muncul pada respons HTML pelacakan
        $resLacak->assertDontSee($passwordSementara);
    }

    /**
     * 16. Status menunggu tampil benar.
     */
    public function test_status_menunggu_tampil_benar(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Calon Menunggu',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Menunggu Peninjauan Admin');
        $response->assertSee('Pengajuan Dalam Antrean');
    }

    /**
     * 17. Status berubah setelah ACC.
     */
    public function test_status_berubah_setelah_acc(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        $pengajuan = Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Calon Akan Di-ACC',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        // ACC oleh admin
        $this->actingAs($admin)->post(route('pengajuan.acc', $pengajuan->id));

        // Lacak status oleh pemohon
        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Disetujui');
    }

    /**
     * 18. Status berubah setelah penolakan.
     */
    public function test_status_berubah_setelah_penolakan(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        $pengajuan = Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Calon Ditolak',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        // Penolakan oleh admin
        $this->actingAs($admin)->post(route('pengajuan.tolak', $pengajuan->id));

        // Lacak status oleh pemohon
        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => $token,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Tidak Dapat Diterima');
    }

    /**
     * 19. Token tetap berlaku setelah status pengajuan berubah (menunggu -> disetujui / ditolak).
     */
    public function test_token_tetap_berlaku_setelah_status_berubah(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $token = Pengajuan::generateToken();

        $pengajuan = Pengajuan::create([
            'kode_pengajuan_hash' => Pengajuan::hashToken($token),
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Uji Token Tetap Berlaku',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        // 1. Cek saat status menunggu
        $res1 = $this->post(route('public.pengajuan.proses-lacak'), ['kode_pelacakan' => $token]);
        $res1->assertSee('Menunggu Peninjauan Admin');

        // 2. Admin ACC pengajuan
        $this->actingAs($admin)->post(route('pengajuan.acc', $pengajuan->id));

        // 3. Cek kembali dengan token yang sama persis
        $res2 = $this->post(route('public.pengajuan.proses-lacak'), ['kode_pelacakan' => $token]);
        $res2->assertSee('Pengajuan Disetujui');
    }

    /**
     * 20. Rate limiting bekerja: maksimal 5 percobaan per menit per IP pada route POST.
     */
    public function test_rate_limiting_bekerja(): void
    {
        $payload = ['kode_pelacakan' => 'PENG-00000000000000000000000000000000'];

        // Lakukan 5 request yang diizinkan (batas throttle:5,1)
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('public.pengajuan.proses-lacak'), $payload);
            $response->assertStatus(200);
        }

        // Request ke-6 harus menghasilkan HTTP 429 Too Many Requests
        $response6 = $this->post(route('public.pengajuan.proses-lacak'), $payload);
        $response6->assertStatus(429);
    }

    /**
     * 21. Pengajuan lama tanpa hash (kode_pengajuan_hash = null) tetap dapat diproses admin.
     */
    public function test_pengajuan_lama_tanpa_hash_tetap_dapat_diproses_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuanLama = Pengajuan::create([
            'kode_pengajuan_hash' => null, // data lama
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Calon Sistem Lama',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $response = $this->actingAs($admin)->post(route('pengajuan.acc', $pengajuanLama->id));
        $response->assertRedirect(route('pengajuan.index'));
        $this->assertSame('disetujui', $pengajuanLama->fresh()->status_pengajuan);
    }

    /**
     * 22. Pengajuan lama tanpa hash tidak menyebabkan error saat dicari.
     */
    public function test_pengajuan_lama_tanpa_hash_tidak_menyebabkan_error(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        Pengajuan::create([
            'kode_pengajuan_hash' => null,
            'kamar_id'            => $kamar->id,
            'nama_calon'          => 'Data Lama Null',
            'no_hp'               => '081234567890',
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
        ]);

        $response = $this->post(route('public.pengajuan.proses-lacak'), [
            'kode_pelacakan' => 'PENG-AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Kode pengajuan tidak ditemukan atau format tidak valid');
    }

    /**
     * 23. Alur ACC lama tetap berjalan normal (User, Penghuni, Sewa, Kamar terisi).
     */
    public function test_alur_acc_lama_tetap_berjalan(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia', 'harga_per_bulan' => 1500000]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Gita Gutawa',
            'no_hp'             => '081234567890',
            'email'             => 'gita@example.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $res = $this->actingAs($admin)->post(route('pengajuan.acc', $pengajuan->id));
        $res->assertRedirect(route('pengajuan.index'));

        // Cek data User baru terbentuk
        $user = User::where('email', 'gita@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('penghuni', $user->role);

        // Cek data Penghuni terbentuk
        $penghuni = Penghuni::where('user_id', $user->id)->first();
        $this->assertNotNull($penghuni);

        // Cek Sewa terbentuk
        $sewa = Sewa::where('pengajuan_id', $pengajuan->id)->first();
        $this->assertNotNull($sewa);
        $this->assertSame('aktif', $sewa->status_sewa);

        // Cek kamar berstatus terisi
        $this->assertSame('terisi', $kamar->fresh()->status_kamar);
    }

    /**
     * 24. Alur penolakan lama tetap berjalan normal (status ditolak, kamar tetap tersedia).
     */
    public function test_alur_penolakan_lama_tetap_berjalan(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Ditolak Normal',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $res = $this->actingAs($admin)->post(route('pengajuan.tolak', $pengajuan->id));
        $res->assertRedirect(route('pengajuan.index'));

        $this->assertSame('ditolak', $pengajuan->fresh()->status_pengajuan);
        $this->assertSame('tersedia', $kamar->fresh()->status_kamar);
    }
}
