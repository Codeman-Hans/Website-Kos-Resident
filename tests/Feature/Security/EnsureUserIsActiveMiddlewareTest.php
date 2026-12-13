<?php

namespace Tests\Feature\Security;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureUserIsActiveMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_aktif_dapat_mengakses_route_terproteksi_sesuai_role(): void
    {
        $admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $penghuni = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->actingAs($admin)->get(route('sewa.index'))->assertOk();
        $this->actingAs($penghuni)->get(route('dashboard'))->assertOk();
        $this->actingAs($pemilik)->get(route('pemilik.laporan'))->assertOk();
    }

    public function test_akun_nonaktif_tidak_dapat_mengakses_route_terproteksi_dan_sesinya_diputus(): void
    {
        $penghuniNonaktif = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => false,
            'force_change_password' => false,
        ]);

        $response = $this->actingAs($penghuniNonaktif)->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $adminNonaktif = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => false,
            'force_change_password' => false,
        ]);

        $this->actingAs($adminNonaktif)
            ->get(route('monitoring.pembayaran'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_penghuni_dan_pemilik_tidak_dapat_mengakses_route_baru_khusus_admin(): void
    {
        $penghuni = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuniModel = Penghuni::create([
            'user_id'      => $penghuni->id,
            'nama_lengkap' => 'Penghuni Uji',
            'nik'          => '3201010101019999',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Uji',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuniModel->id,
            'tanggal_mulai' => now()->toDateString(),
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => now()->toDateString(),
            'periode_mulai'     => now()->toDateString(),
            'periode_selesai'   => now()->addMonth()->subDay()->toDateString(),
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        foreach ([$penghuni, $pemilik] as $user) {
            $this->actingAs($user)->get(route('monitoring.pembayaran'))->assertForbidden();
            $this->actingAs($user)->post(route('sewa.checkout', $sewa->id))->assertForbidden();
            $this->actingAs($user)->post(route('monitoring.rekonsiliasi', $pembayaran->id))->assertForbidden();
        }
    }

    public function test_route_publik_dan_tamu_tetap_berjalan_normal(): void
    {
        $this->get(route('public.kamar'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('monitoring.pembayaran'))->assertRedirect(route('login'));
    }
}
