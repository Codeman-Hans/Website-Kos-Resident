<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentInstructionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a Penghuni user with a linked Penghuni profile and active Sewa,
     * matching the fixture pattern from PenghuniPembayaranTest.
     */
    private function createPenghuniWithSewa(): array
    {
        $user = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $kamar = Kamar::factory()->create(['nomor_kamar' => 'K-101']);

        $penghuni = Penghuni::create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Test Penghuni PAY02',
            'nik'          => '3201010000000001',
            'no_hp'        => '081200000001',
        ]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Test Penghuni PAY02',
            'no_hp'             => '081200000001',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-01-01',
            'harga_sewa'    => 800000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        return compact('user', 'penghuni', 'sewa', 'kamar');
    }

    // -----------------------------------------------------------------------
    // 1. Halaman bayar-sewa: fallback saat konfigurasi kosong
    // Teks aktual di blade (line 13): "Informasi pembayaran belum tersedia."
    // (teks yang sama juga muncul di body: "Informasi pembayaran belum tersedia. Silakan hubungi admin.")
    // -----------------------------------------------------------------------
    #[Test]
    public function test_shows_fallback_when_payment_config_is_missing(): void
    {
        config([
            'payment.bank_name'      => '',
            'payment.account_number' => '',
            'payment.account_holder' => '',
        ]);

        ['user' => $user] = $this->createPenghuniWithSewa();

        $response = $this->actingAs($user)->get(route('portal.pembayaran.create'));
        $response->assertStatus(200);
        // Blade menampilkan teks ini ketika salah satu config kosong (line 13 & 25):
        $response->assertSee('Informasi pembayaran belum tersedia');
    }

    // -----------------------------------------------------------------------
    // 2. Halaman bayar-sewa: tampilkan rekening saat config lengkap
    // -----------------------------------------------------------------------
    #[Test]
    public function test_displays_bank_information_when_config_is_complete(): void
    {
        config([
            'payment.bank_name'      => 'Bank Dummy',
            'payment.account_number' => '1234567890',
            'payment.account_holder' => 'Kontoholder',
        ]);

        ['user' => $user] = $this->createPenghuniWithSewa();

        $response = $this->actingAs($user)->get(route('portal.pembayaran.create'));
        $response->assertStatus(200);
        $response->assertSee('<strong>Bank:</strong> Bank Dummy', false);
        $response->assertSee('<strong>Rekening:</strong> 1234567890', false);
        $response->assertSee('<strong>Atas Nama:</strong> Kontoholder', false);
    }

    // -----------------------------------------------------------------------
    // 3. Halaman bayar-sewa: panel petunjuk transfer ada
    // Teks tombol aktual (line 11): "Petunjuk Transfer" — hanya saat config lengkap
    // Atribut collapse: data-bs-toggle="collapse" selalu ada pada <a> (line 9)
    // -----------------------------------------------------------------------
    #[Test]
    public function test_transfer_panel_is_present_on_sewa_page(): void
    {
        config([
            'payment.bank_name'      => 'Bank Test',
            'payment.account_number' => '9999999999',
            'payment.account_holder' => 'Pemilik Test',
        ]);

        ['user' => $user] = $this->createPenghuniWithSewa();

        $response = $this->actingAs($user)->get(route('portal.pembayaran.create'));
        $response->assertStatus(200);
        $response->assertSee('Petunjuk Transfer');
        $response->assertSee('data-bs-toggle="collapse"', false);
    }

    // -----------------------------------------------------------------------
    // 4. Dashboard penghuni: panel instruksi listrik ada
    // Teks aktual: "Instruksi Transfer Listrik" — hanya muncul saat sewa aktif
    // -----------------------------------------------------------------------
    #[Test]
    public function test_transfer_panel_is_present_on_listrik_section(): void
    {
        ['user' => $user] = $this->createPenghuniWithSewa();

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Instruksi Transfer Listrik');
        $response->assertSee('data-bs-toggle="collapse"', false);
    }

    // -----------------------------------------------------------------------
    // 5. Navbar main layout: tombol WhatsApp muncul untuk Penghuni
    // URL: https://wa.me/ + digit saja dari "+62 812-3456-7890" = 6281234567890
    // -----------------------------------------------------------------------
    #[Test]
    public function test_whatsapp_button_is_visible_for_penghuni_and_uses_valid_number(): void
    {
        config(['payment.admin_whatsapp' => '+62 812-3456-7890']);

        ['user' => $user] = $this->createPenghuniWithSewa();

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Hubungi Admin');
        $response->assertSee('https://wa.me/6281234567890');
    }

    // -----------------------------------------------------------------------
    // 6. Navbar main layout: fallback saat nomor WhatsApp kosong
    // -----------------------------------------------------------------------
    #[Test]
    public function test_whatsapp_button_shows_fallback_when_number_missing(): void
    {
        config(['payment.admin_whatsapp' => '']);

        ['user' => $user] = $this->createPenghuniWithSewa();

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('WhatsApp admin belum diatur');
    }
}
