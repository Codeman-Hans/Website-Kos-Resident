<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminResetPasswordPenghuniTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniUser;
    private Penghuni $penghuni;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->penghuniUser = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
            'password'              => Hash::make('passwordlama'),
        ]);

        $this->penghuni = Penghuni::factory()->create([
            'user_id'      => $this->penghuniUser->id,
            'nama_lengkap' => 'Budi Penghuni',
            'no_hp'        => '081234567890',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // A. Credential flash akun_baru setelah ACC
    // ─────────────────────────────────────────────────────────────────────────

    public function test_acc_menghasilkan_flash_akun_baru_dengan_kunci_yang_benar(): void
    {
        $kamar = Kamar::factory()->create([
            'status_kamar'    => 'tersedia',
            'harga_per_bulan' => 800000,
        ]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Siti Rahayu',
            'no_hp'             => '085678901234',
            'email'             => 'siti@example.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $response->assertRedirect(route('pengajuan.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('akun_baru');

        $akunBaru = session('akun_baru');
        $this->assertArrayHasKey('email',          $akunBaru);
        $this->assertArrayHasKey('password',       $akunBaru);
        $this->assertArrayHasKey('nama',           $akunBaru);
        $this->assertArrayHasKey('nomor_kamar',    $akunBaru);
        $this->assertArrayHasKey('no_hp',          $akunBaru);
        $this->assertArrayHasKey('is_dummy_email', $akunBaru);

        $this->assertSame('Siti Rahayu',   $akunBaru['nama']);
        $this->assertSame('siti@example.com', $akunBaru['email']);
        $this->assertFalse($akunBaru['is_dummy_email']);
    }

    public function test_acc_tanpa_email_menghasilkan_is_dummy_email_true_dan_email_dari_no_hp(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Joko Tanpa Email',
            'no_hp'             => '089999888777',
            'email'             => null,
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $akunBaru = session('akun_baru');
        $this->assertNotNull($akunBaru);
        $this->assertTrue($akunBaru['is_dummy_email']);
        $this->assertSame('089999888777@koskos.com', $akunBaru['email']);
    }

    public function test_password_sementara_tidak_ada_dalam_session_success_message(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Rina Tes WA',
            'no_hp'             => '08567891234',
            'email'             => 'rina@test.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        // Password ada di akun_baru (terpisah), bukan dalam pesan 'success'
        $akunBaru      = session('akun_baru');
        $successPesan  = session('success');

        $this->assertNotEmpty($akunBaru['password']);
        // Pesan success tidak boleh mengandung password plaintext
        $this->assertStringNotContainsString($akunBaru['password'], $successPesan);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // B. Normalisasi nomor HP untuk link WhatsApp (logika di view, diuji di controller context)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @dataProvider providerNomorHP
     */
    #[DataProvider('providerNomorHP')]
    public function test_normalisasi_nomor_hp_menghasilkan_format_62(string $input, string $expected): void
    {
        $digits = preg_replace('/\D/', '', $input);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        // +62 sudah distrip oleh preg_replace — hanya angka tersisa
        $this->assertSame($expected, $digits);
    }

    public static function providerNomorHP(): array
    {
        return [
            'awalan 08'  => ['081234567890',  '6281234567890'],
            'awalan 628' => ['6281234567890', '6281234567890'],
            'awalan +62' => ['+6281234567890', '6281234567890'],
            'spasi/strip' => ['0812-3456-7890', '6281234567890'],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // C. Reset Password Penghuni
    // ─────────────────────────────────────────────────────────────────────────

    public function test_admin_dapat_reset_password_penghuni(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('penghuni.reset-password', $this->penghuni->id));

        $response->assertRedirect(route('penghuni.index'));
        $response->assertSessionHas('reset_password_info');

        $info = session('reset_password_info');
        $this->assertArrayHasKey('nama',         $info);
        $this->assertArrayHasKey('id_login',     $info);
        $this->assertArrayHasKey('password_baru', $info);
        $this->assertSame('Budi Penghuni', $info['nama']);
        $this->assertNotEmpty($info['password_baru']);
    }

    public function test_reset_password_memperbarui_hash_dan_force_change_password(): void
    {
        $this->actingAs($this->admin)
            ->post(route('penghuni.reset-password', $this->penghuni->id));

        $info = session('reset_password_info');
        $this->penghuniUser->refresh();

        // Password lama tidak lagi valid
        $this->assertFalse(Hash::check('passwordlama', $this->penghuniUser->password));
        // Password baru valid
        $this->assertTrue(Hash::check($info['password_baru'], $this->penghuniUser->password));
        // force_change_password harus true
        $this->assertTrue((bool) $this->penghuniUser->force_change_password);
    }

    public function test_admin_tidak_dapat_reset_password_pemilik(): void
    {
        $pemilikUser = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $pemilikPenghuni = Penghuni::factory()->create(['user_id' => $pemilikUser->id]);

        $response = $this->actingAs($this->admin)
            ->post(route('penghuni.reset-password', $pemilikPenghuni->id));

        $response->assertSessionHas('error');
        // Password pemilik tidak berubah
        $pemilikUser->refresh();
        $this->assertFalse((bool) $pemilikUser->force_change_password);
    }

    public function test_penghuni_tidak_dapat_mengakses_reset_password_orang_lain(): void
    {
        $response = $this->actingAs($this->penghuniUser)
            ->post(route('penghuni.reset-password', $this->penghuni->id));

        $response->assertStatus(403);
    }

    public function test_tamu_diarahkan_ke_login_saat_akses_reset_password(): void
    {
        $response = $this->post(route('penghuni.reset-password', $this->penghuni->id));

        $response->assertRedirect(route('login'));
    }

    public function test_pemilik_tidak_dapat_melakukan_reset_password_sebagai_pelaku(): void
    {
        $pemilikUser = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
            'password'              => Hash::make('password_pemilik_awal'),
        ]);

        $pemilikPenghuni = Penghuni::factory()->create([
            'user_id'      => $pemilikUser->id,
            'nama_lengkap' => 'Bapak Pemilik Kos',
            'no_hp'        => '081299998888',
        ]);

        // Login sebagai Pemilik dan kirim POST ke penghuni.reset-password
        $response = $this->actingAs($pemilikUser)
            ->post(route('penghuni.reset-password', $pemilikPenghuni->id));

        // Pastikan respons HTTP 403 Forbidden
        $response->assertStatus(403);

        // Pastikan password akun target tidak berubah dan force_change_password tidak aktif
        $pemilikUser->refresh();
        $this->assertTrue(Hash::check('password_pemilik_awal', $pemilikUser->password));
        $this->assertFalse((bool) $pemilikUser->force_change_password);

        // Pastikan juga Pemilik tidak dapat mereset akun penghuni umum
        $targetPenghuniUser = $this->penghuniUser;
        $responseTarget = $this->actingAs($pemilikUser)
            ->post(route('penghuni.reset-password', $this->penghuni->id));
        $responseTarget->assertStatus(403);
        $this->assertTrue(Hash::check('passwordlama', $targetPenghuniUser->fresh()->password));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // D. Pengujian Keamanan Tautan WhatsApp
    // ─────────────────────────────────────────────────────────────────────────

    public function test_tautan_whatsapp_di_pengajuan_tidak_membocorkan_password_sementara(): void
    {
        $secretPassword = 'RAHASIA_' . Str::random(12);

        $response = $this->actingAs($this->admin)
            ->withSession([
                'akun_baru' => [
                    'email'          => 'budi.baru@example.com',
                    'password'       => $secretPassword,
                    'nama'           => 'Budi Baru',
                    'nomor_kamar'    => 'K-101',
                    'no_hp'          => '081234567890',
                    'is_dummy_email' => false,
                ],
            ])
            ->get(route('pengajuan.index'));

        $response->assertStatus(200);

        // Ambil atribut href dari link WhatsApp
        $content = $response->getContent();
        preg_match('/href="([^"]*wa\.me[^"]*)"/', $content, $matches);

        $this->assertNotEmpty($matches, 'Link WhatsApp tidak ditemukan pada halaman pengajuan.');
        $waHref = $matches[1];

        // Pastikan link WhatsApp valid dan memiliki parameter ?text=
        $this->assertStringContainsString('https://wa.me/6281234567890', $waHref);
        $this->assertStringContainsString('?text=', $waHref);

        // Pastikan password sementara TIDAK ada di seluruh href maupun parameter ?text=
        $this->assertStringNotContainsString($secretPassword, $waHref);
        $this->assertStringNotContainsString(rawurlencode($secretPassword), $waHref);
    }

    public function test_tautan_whatsapp_di_penghuni_tidak_membocorkan_password_baru(): void
    {
        $secretPassword = 'RESET_' . Str::random(12);

        $response = $this->actingAs($this->admin)
            ->withSession([
                'reset_password_info' => [
                    'nama'          => 'Budi Penghuni',
                    'no_hp'         => '081234567890',
                    'id_login'      => 'budi@koskos.com',
                    'password_baru' => $secretPassword,
                ],
            ])
            ->get(route('penghuni.index'));

        $response->assertStatus(200);

        // Ambil atribut href dari link WhatsApp
        $content = $response->getContent();
        preg_match('/href="([^"]*wa\.me[^"]*)"/', $content, $matches);

        $this->assertNotEmpty($matches, 'Link WhatsApp tidak ditemukan pada halaman kelola penghuni.');
        $waHref = $matches[1];

        // Pastikan link WhatsApp valid dan memiliki parameter ?text=
        $this->assertStringContainsString('https://wa.me/6281234567890', $waHref);
        $this->assertStringContainsString('?text=', $waHref);

        // Pastikan password baru TIDAK ada di seluruh href maupun parameter ?text=
        $this->assertStringNotContainsString($secretPassword, $waHref);
        $this->assertStringNotContainsString(rawurlencode($secretPassword), $waHref);
    }
}
