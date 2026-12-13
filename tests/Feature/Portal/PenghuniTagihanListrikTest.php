<?php

namespace Tests\Feature\Portal;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenghuniTagihanListrikTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenghuniDenganSewa(string $email, string $nomorKamar, string $statusSewa = 'aktif'): array
    {
        $user = User::create([
            'nama'                  => 'Penghuni ' . $nomorKamar,
            'email'                 => $email,
            'password'              => Hash::make('password123456'),
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $penghuni = Penghuni::create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Penghuni ' . $nomorKamar,
            'nik'          => 'NIK-' . $user->id,
            'no_hp'        => '0812000000' . $user->id,
        ]);

        $kamar = Kamar::create([
            'nomor_kamar'     => $nomorKamar,
            'tipe_kamar'      => 'VIP',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => $statusSewa === 'aktif' ? 'terisi' : 'tersedia',
        ]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni ' . $nomorKamar,
            'no_hp'             => '0812000000' . $user->id,
            'email'             => $email,
            'tanggal_pengajuan' => '2026-10-01',
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-10-01',
            'harga_sewa'    => 1200000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => $statusSewa,
        ]);

        return compact('user', 'penghuni', 'kamar', 'sewa');
    }

    public function test_penghuni_dapat_melihat_semua_status_tagihan_miliknya_dan_tidak_melihat_tagihan_lain(): void
    {
        $p1 = $this->buatPenghuniDenganSewa('p1@example.test', 'T01');
        $p2 = $this->buatPenghuniDenganSewa('p2@example.test', 'T02');

        TagihanListrik::create(['sewa_id' => $p1['sewa']->id, 'bulan' => 9, 'tahun' => 2026, 'nominal_tagihan' => 101000, 'status_tagihan' => 'lunas']);
        TagihanListrik::create(['sewa_id' => $p1['sewa']->id, 'bulan' => 10, 'tahun' => 2026, 'nominal_tagihan' => 102000, 'status_tagihan' => 'menunggu_verifikasi']);
        TagihanListrik::create(['sewa_id' => $p1['sewa']->id, 'bulan' => 11, 'tahun' => 2026, 'nominal_tagihan' => 103000, 'status_tagihan' => 'ditolak', 'catatan_admin' => 'Buram']);
        TagihanListrik::create(['sewa_id' => $p1['sewa']->id, 'bulan' => 12, 'tahun' => 2026, 'nominal_tagihan' => 104000, 'status_tagihan' => 'belum_bayar']);

        TagihanListrik::create(['sewa_id' => $p2['sewa']->id, 'bulan' => 12, 'tahun' => 2026, 'nominal_tagihan' => 999000, 'status_tagihan' => 'belum_bayar']);

        $response = $this->actingAs($p1['user'])->get(route('portal.tagihan.index'));

        $response->assertOk()
            ->assertSee('Tagihan Listrik')
            ->assertSee('101.000')
            ->assertSee('102.000')
            ->assertSee('103.000')
            ->assertSee('104.000')
            ->assertSee('Lunas')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Ditolak')
            ->assertSee('Belum Bayar')
            ->assertDontSee('999.000');
    }

    public function test_penghuni_tidak_dapat_membayar_tagihan_milik_penghuni_lain(): void
    {
        Storage::fake('local');
        $p1 = $this->buatPenghuniDenganSewa('p1b@example.test', 'T03');
        $p2 = $this->buatPenghuniDenganSewa('p2b@example.test', 'T04');

        $tagihanP2 = TagihanListrik::create([
            'sewa_id'         => $p2['sewa']->id,
            'bulan'           => 12,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $response = $this->actingAs($p1['user'])->post(route('portal.tagihan.bayar', $tagihanP2), [
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ]);

        $response->assertForbidden();
    }

    public function test_penghuni_yang_sudah_checkout_tetap_dapat_melihat_riwayat_tagihan_historis(): void
    {
        $p = $this->buatPenghuniDenganSewa('checkout@example.test', 'T05', 'selesai');

        TagihanListrik::create([
            'sewa_id'         => $p['sewa']->id,
            'bulan'           => 11,
            'tahun'           => 2026,
            'nominal_tagihan' => 88000,
            'status_tagihan'  => 'lunas',
        ]);

        $this->actingAs($p['user'])
            ->get(route('portal.tagihan.index'))
            ->assertOk()
            ->assertSee('88.000')
            ->assertSee('Lunas');
    }

    public function test_halaman_login_memiliki_tombol_show_hide_password_dan_login_tetap_berfungsi(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="togglePasswordBtn"', false)
            ->assertSee('type="button"', false)
            ->assertSee('aria-label="Tampilkan password"', false)
            ->assertSee('bi-eye', false);

        $user = User::create([
            'nama'                  => 'Admin Uji',
            'email'                 => 'admin.uji@example.test',
            'password'              => Hash::make('password123456'),
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->post(route('login'), [
            'email'    => $user->email,
            'password' => 'password123456',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }
}
