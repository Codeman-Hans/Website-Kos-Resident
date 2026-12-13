<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSewaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniUser;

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
        ]);
    }

    private function createPenghuni(array $attributes = []): Penghuni
    {
        $user = User::factory()->create(['role' => 'penghuni']);

        return Penghuni::create(array_merge([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Penghuni Test',
            'nik'          => '3201' . fake()->unique()->numerify('############'),
            'no_hp'        => '081234567890',
        ], $attributes));
    }

    public function test_admin_dapat_melihat_daftar_sewa_dengan_relasi_yang_jelas(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'K-88']);
        $penghuni = $this->createPenghuni([
            'nama_lengkap' => 'Bambang Sudirman',
            'nik'          => '3201018888880001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Bambang Sudirman',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->toDateString(),
            'harga_sewa'      => 1000000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('sewa.index'));

        $response->assertStatus(200);
        $response->assertSee('K-88');
        $response->assertSee('Bambang Sudirman');
    }

    public function test_pembuatan_sewa_aktif_mengubah_status_kamar_menjadi_terisi(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $penghuni = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Baru',
            'nik'          => '3201011111110001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Baru',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $payload = [
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->toDateString(),
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ];

        $response = $this->actingAs($this->admin)->post(route('sewa.store'), $payload);

        $response->assertRedirect(route('sewa.index'));
        $response->assertSessionHas('success');

        $this->assertSame('terisi', $kamar->fresh()->status_kamar);
    }

    public function test_pembuatan_sewa_aktif_ditolak_jika_kamar_sudah_memiliki_sewa_aktif_lain(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuni1 = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Satu',
            'nik'          => '3201012222220001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan1 = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Satu',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        // Sewa aktif pertama
        Sewa::create([
            'pengajuan_id'    => $pengajuan1->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni1->id,
            'tanggal_mulai'   => now()->toDateString(),
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        // Percobaan sewa aktif kedua pada kamar yang sama
        $penghuni2 = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Dua',
            'nik'          => '3201013333330001',
            'no_hp'        => '081234567899',
        ]);
        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Dua',
            'no_hp'             => '081234567899',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $payload = [
            'pengajuan_id'    => $pengajuan2->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni2->id,
            'tanggal_mulai'   => now()->toDateString(),
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ];

        $response = $this->actingAs($this->admin)->post(route('sewa.store'), $payload);

        $response->assertSessionHasErrors('status_sewa');
        $this->assertDatabaseMissing('sewa', ['pengajuan_id' => $pengajuan2->id]);
    }

    public function test_perubahan_status_sewa_aktif_ke_selesai_ditolak_melalui_sewa_update(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuni = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Mau Keluar',
            'nik'          => '3201014444440001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Mau Keluar',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => now()->subMonths(6)->toDateString(),
            'harga_sewa'    => 850000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        // Penutupan sewa lewat PUT /sewa/{sewa} wajib ditolak
        $response = $this->actingAs($this->admin)->put(route('sewa.update', $sewa->id), [
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => $sewa->tanggal_mulai,
            'tanggal_selesai' => now()->toDateString(),
            'harga_sewa'      => $sewa->harga_sewa,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'selesai',
        ]);

        $response->assertSessionHasErrors('status_sewa');
        $this->assertSame('aktif', $sewa->fresh()->status_sewa);
        $this->assertSame('terisi', $kamar->fresh()->status_kamar);
    }

    public function test_kamar_maintenance_tidak_dapat_diaktifkan_kembali_melalui_sewa_update(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'maintenance']);
        $penghuni = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Kamar Rusak',
            'nik'          => '3201016666660001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Kamar Rusak',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => now()->subMonths(3)->toDateString(),
            'harga_sewa'    => 850000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'selesai',
        ]);

        $response = $this->actingAs($this->admin)->put(route('sewa.update', $sewa->id), [
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => $sewa->tanggal_mulai,
            'tanggal_selesai' => now()->toDateString(),
            'harga_sewa'      => $sewa->harga_sewa,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        $response->assertSessionHasErrors('status_sewa');
        $this->assertSame('selesai', $sewa->fresh()->status_sewa);
        $this->assertSame('maintenance', $kamar->fresh()->status_kamar);
    }

    public function test_perubahan_harga_sewa_pola_bayar_dan_tanggal_mulai_ditolak_jika_sudah_ada_pembayaran(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuni = $this->createPenghuni();
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => $penghuni->nama_lengkap,
            'no_hp'             => $penghuni->no_hp,
            'tanggal_pengajuan' => '2026-01-01',
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-15',
            'periode_mulai'     => '2026-01-15',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        $response = $this->actingAs($this->admin)->put(route('sewa.update', $sewa->id), [
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => '2026-02-01',
            'tanggal_selesai' => '2026-12-31',
            'harga_sewa'      => 1500000,
            'pola_bayar'      => 'semester',
            'status_sewa'     => 'aktif',
        ]);

        $response->assertSessionHasErrors(['harga_sewa', 'pola_bayar', 'tanggal_mulai']);
        $fresh = $sewa->fresh();
        $this->assertSame(1000000, (int) $fresh->harga_sewa);
        $this->assertSame('bulanan', $fresh->pola_bayar);
        $this->assertSame('2026-01-15', $fresh->tanggal_mulai);
    }

    public function test_perubahan_harga_sewa_pola_bayar_dan_tanggal_mulai_diizinkan_jika_belum_ada_pembayaran(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuni = $this->createPenghuni();
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => $penghuni->nama_lengkap,
            'no_hp'             => $penghuni->no_hp,
            'tanggal_pengajuan' => '2026-01-01',
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->put(route('sewa.update', $sewa->id), [
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => '2026-02-01',
            'tanggal_selesai' => '2026-12-31',
            'harga_sewa'      => 5500000,
            'pola_bayar'      => 'semester',
            'status_sewa'     => 'aktif',
        ]);

        $response->assertRedirect(route('sewa.index'));
        $fresh = $sewa->fresh();
        $this->assertSame(5500000, (int) $fresh->harga_sewa);
        $this->assertSame('semester', $fresh->pola_bayar);
        $this->assertSame('2026-02-01', $fresh->tanggal_mulai);
    }

    public function test_admin_dapat_membuat_sewa_aktif_untuk_penghuni_nonaktif_dan_akun_kembali_aktif(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $userNonaktif = User::factory()->create(['role' => 'penghuni', 'is_active' => false]);
        $penghuni = Penghuni::create([
            'user_id'      => $userNonaktif->id,
            'nama_lengkap' => 'Penghuni Lama Kembali',
            'nik'          => '3201015555550001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => $penghuni->nama_lengkap,
            'no_hp'             => $penghuni->no_hp,
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        $response = $this->actingAs($this->admin)->post(route('sewa.store'), [
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => now()->toDateString(),
            'harga_sewa'    => 950000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        $response->assertRedirect(route('sewa.index'));
        $this->assertTrue($userNonaktif->fresh()->is_active);
        $this->assertSame('terisi', $kamar->fresh()->status_kamar);
    }

    public function test_pengubahan_penghuni_pada_sewa_aktif_menjaga_konsistensi_status_akun(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuniLama = $this->createPenghuni(['nama_lengkap' => 'Penghuni Lama']);
        $userBaru = User::factory()->create(['role' => 'penghuni', 'is_active' => false]);
        $penghuniBaru = Penghuni::create([
            'user_id'      => $userBaru->id,
            'nama_lengkap' => 'Penghuni Baru',
            'nik'          => '3201015555550002',
            'no_hp'        => '081234567891',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Lama',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuniLama->id,
            'tanggal_mulai' => now()->toDateString(),
            'harga_sewa'    => 900000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->put(route('sewa.update', $sewa->id), [
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuniBaru->id,
            'tanggal_mulai' => $sewa->tanggal_mulai,
            'harga_sewa'    => $sewa->harga_sewa,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        $response->assertRedirect(route('sewa.index'));
        $this->assertSame($penghuniBaru->id, $sewa->fresh()->penghuni_id);
        $this->assertTrue($userBaru->fresh()->is_active);
        $this->assertFalse($penghuniLama->user->fresh()->is_active);
    }

    public function test_penghapusan_sewa_aktif_ditolak(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $penghuni = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Aktif',
            'nik'          => '3201017777770001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Aktif',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->toDateString(),
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('sewa.destroy', $sewa->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('sewa', ['id' => $sewa->id]);
    }

    public function test_penghapusan_sewa_dengan_riwayat_transaksi_ditolak(): void
    {
        $kamar = Kamar::factory()->create();
        $penghuni = $this->createPenghuni([
            'nama_lengkap' => 'Penghuni Punya Bayar',
            'nik'          => '3201019999990001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Punya Bayar',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        $sewa = Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->subMonths(2)->toDateString(),
            'tanggal_selesai' => now()->subMonth()->toDateString(),
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'selesai',
        ]);

        // Buat riwayat pembayaran sewa terkait
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => now()->subMonths(2)->toDateString(),
            'periode_mulai'     => now()->subMonths(2)->toDateString(),
            'periode_selesai'   => now()->subMonth()->toDateString(),
            'nominal'           => 850000,
            'status_verifikasi' => 'diterima',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('sewa.destroy', $sewa->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('sewa', ['id' => $sewa->id]);
    }

    public function test_non_admin_ditolak_403_saat_mengakses_modul_sewa(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('sewa.index'));
        $response->assertStatus(403);
    }
}
