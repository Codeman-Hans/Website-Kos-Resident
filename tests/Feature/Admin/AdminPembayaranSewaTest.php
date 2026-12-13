<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\RekonsiliasiPembayaran;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPembayaranSewaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniUser;
    private Sewa $sewa;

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

        $kamar = Kamar::factory()->create(['nomor_kamar' => 'K-101']);
        $penghuni = Penghuni::create([
            'user_id'      => $this->penghuniUser->id,
            'nama_lengkap' => 'Budi Santoso',
            'nik'          => '3201019999990001',
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Budi Santoso',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewa = Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 900000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);
    }

    public function test_admin_dapat_melihat_daftar_pembayaran_sewa(): void
    {
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-01-02',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 900000,
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->get(route('pembayaran_sewa.index'));

        $response->assertStatus(200);
        $response->assertSee('K-101');
        $response->assertSee('Budi Santoso');
        $response->assertSee('900.000');
    }

    public function test_admin_dapat_mencatat_pembayaran_sewa_manual(): void
    {
        $payload = [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-02-01',
            'periode_mulai'     => '2026-02-01',
            'periode_selesai'   => '2026-02-28',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
            'catatan_admin'     => 'Dibayar tunai di kantor',
        ];

        $response = $this->actingAs($this->admin)->post(route('pembayaran_sewa.store'), $payload);

        $response->assertRedirect(route('pembayaran_sewa.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pembayaran_sewa', [
            'sewa_id'           => $this->sewa->id,
            'periode_mulai'     => '2026-02-01',
            'periode_selesai'   => '2026-02-28',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
            'verified_by'       => $this->admin->id,
        ]);
    }

    public function test_pencatatan_pembayaran_sewa_gagal_jika_periode_duplikat(): void
    {
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-03-01',
            'periode_mulai'     => '2026-03-01',
            'periode_selesai'   => '2026-03-31',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
        ]);

        $payload = [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-03-02',
            'periode_mulai'     => '2026-03-01', // duplikat
            'periode_selesai'   => '2026-03-31', // duplikat
            'nominal'           => 900000,
            'status_verifikasi' => 'menunggu',
        ];

        $response = $this->actingAs($this->admin)->post(route('pembayaran_sewa.store'), $payload);

        $response->assertSessionHasErrors('periode_mulai');
    }

    public function test_admin_dapat_menyetujui_pembayaran_sewa(): void
    {
        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-04-01',
            'periode_mulai'     => '2026-04-01',
            'periode_selesai'   => '2026-04-30',
            'nominal'           => 900000,
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pembayaran_sewa.verifikasi', $pembayaran->id), [
            'status_verifikasi' => 'diterima',
            'catatan_admin'     => 'Pembayaran terverifikasi via mutasi bank',
        ]);

        $response->assertSessionHas('success');

        $pembayaran->refresh();
        $this->assertSame('diterima', $pembayaran->status_verifikasi);
        $this->assertSame($this->admin->id, $pembayaran->verified_by);
        $this->assertNotNull($pembayaran->verified_at);
        $this->assertSame('Pembayaran terverifikasi via mutasi bank', $pembayaran->catatan_admin);
    }

    public function test_admin_dapat_menolak_pembayaran_sewa_dengan_catatan(): void
    {
        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-05-01',
            'periode_mulai'     => '2026-05-01',
            'periode_selesai'   => '2026-05-31',
            'nominal'           => 500000, // kurang
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pembayaran_sewa.verifikasi', $pembayaran->id), [
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Nominal kurang Rp 400.000, mohon lengkapi kekurangan',
        ]);

        $response->assertSessionHas('success');

        $pembayaran->refresh();
        $this->assertSame('ditolak', $pembayaran->status_verifikasi);
        $this->assertSame($this->admin->id, $pembayaran->verified_by);
        $this->assertSame('Nominal kurang Rp 400.000, mohon lengkapi kekurangan', $pembayaran->catatan_admin);
    }

    public function test_admin_dapat_mengedit_pembayaran_sewa(): void
    {
        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-06-01',
            'periode_mulai'     => '2026-06-01',
            'periode_selesai'   => '2026-06-30',
            'nominal'           => 850000,
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->put(route('pembayaran_sewa.update', $pembayaran->id), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-06-02',
            'periode_mulai'     => '2026-06-01',
            'periode_selesai'   => '2026-06-30',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
            'catatan_admin'     => 'Disesuaikan dengan nominal sewa',
        ]);

        $response->assertRedirect(route('pembayaran_sewa.index'));
        $pembayaran->refresh();
        $this->assertEquals(900000, $pembayaran->nominal);
        $this->assertSame('diterima', $pembayaran->status_verifikasi);
    }

    public function test_admin_dapat_menghapus_pembayaran_sewa_dan_membersihkan_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $file = UploadedFile::fake()->image('bukti_transfer.jpg');
        $path = $file->store('bukti-transfer', 'local');

        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-07-01',
            'periode_mulai'     => '2026-07-01',
            'periode_selesai'   => '2026-07-31',
            'nominal'           => 900000,
            'bukti_transfer'    => $path,
            'status_verifikasi' => 'menunggu',
        ]);

        Storage::disk('local')->assertExists($path);

        $response = $this->actingAs($this->admin)->delete(route('pembayaran_sewa.destroy', $pembayaran->id));

        $response->assertRedirect(route('pembayaran_sewa.index'));
        $this->assertDatabaseMissing('pembayaran_sewa', ['id' => $pembayaran->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_non_admin_ditolak_403_saat_mengakses_modul_pembayaran_sewa(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('pembayaran_sewa.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($this->penghuniUser)->post(route('pembayaran_sewa.store'), []);
        $responsePost->assertStatus(403);

        $pemilik = User::factory()->create(['role' => 'pemilik', 'is_active' => true, 'force_change_password' => false]);
        $this->actingAs($pemilik)->get(route('pembayaran_sewa.index'))->assertForbidden();
        $this->actingAs($pemilik)->post(route('pembayaran_sewa.store'), [])->assertForbidden();
    }

    public function test_admin_ditolak_mencatat_pembayaran_dengan_nominal_atau_periode_tidak_valid(): void
    {
        // Nominal kurang/lebih
        $this->actingAs($this->admin)->post(route('pembayaran_sewa.store'), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-03-01',
            'periode_mulai'     => '2026-03-01',
            'periode_selesai'   => '2026-03-31',
            'nominal'           => 950000,
            'status_verifikasi' => 'diterima',
        ])->assertSessionHasErrors('nominal');

        // Periode tidak cocok siklus anniversary
        $this->actingAs($this->admin)->post(route('pembayaran_sewa.store'), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-03-05',
            'periode_mulai'     => '2026-03-05',
            'periode_selesai'   => '2026-04-04',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
        ])->assertSessionHasErrors('periode_mulai');
    }

    public function test_admin_tidak_dapat_merusak_atau_menolak_pembayaran_yang_sudah_direkonsiliasi(): void
    {
        $historis = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-04-02',
            'periode_mulai'     => '2026-04-02',
            'periode_selesai'   => '2026-04-30',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
        ]);

        RekonsiliasiPembayaran::create([
            'sewa_id'             => $this->sewa->id,
            'pembayaran_sewa_id'  => $historis->id,
            'siklus_mulai'        => '2026-04-01',
            'siklus_selesai'      => '2026-04-30',
            'catatan_pemeriksaan' => 'Cocok dengan siklus April.',
            'diperiksa_oleh'      => $this->admin->id,
            'diperiksa_at'        => now(),
        ]);

        // Coba catat pembayaran baru pada siklus yang sudah direkonsiliasi -> ditolak
        $this->actingAs($this->admin)->post(route('pembayaran_sewa.store'), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-04-01',
            'periode_mulai'     => '2026-04-01',
            'periode_selesai'   => '2026-04-30',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
        ])->assertSessionHasErrors('periode_mulai');

        // Coba edit pembayaran yang sudah direkonsiliasi -> ditolak
        $this->actingAs($this->admin)->put(route('pembayaran_sewa.update', $historis->id), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-04-02',
            'periode_mulai'     => '2026-04-01',
            'periode_selesai'   => '2026-04-30',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
        ])->assertSessionHasErrors('periode_mulai');

        // Coba tolak via verifikasi() -> ditolak
        $this->actingAs($this->admin)->post(route('pembayaran_sewa.verifikasi', $historis->id), [
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Tidak boleh ditolak.',
        ])->assertSessionHas('error');

        $this->assertSame('diterima', $historis->fresh()->status_verifikasi);
    }

    public function test_tombol_whatsapp_verifikasi_tampil_aman_untuk_diterima_dan_ditolak(): void
    {
        $diterima = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-01-02',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 900000,
            'bukti_transfer'    => 'bukti-transfer/rahasia.jpg',
            'status_verifikasi' => 'diterima',
        ]);

        $ditolak = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-02-02',
            'periode_mulai'     => '2026-02-01',
            'periode_selesai'   => '2026-02-28',
            'nominal'           => 900000,
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Foto terpotong',
        ]);

        $resIndex = $this->actingAs($this->admin)->get(route('pembayaran_sewa.index'));
        $resIndex->assertOk();
        $resIndex->assertSee('WA Konfirmasi');
        $resIndex->assertSee('WA Penolakan');
        $resIndex->assertSee('https://wa.me/6281234567890');

        $resShow = $this->actingAs($this->admin)->get(route('pembayaran_sewa.show', $ditolak->id));
        $resShow->assertOk();
        $resShow->assertSee('Kirim WA Penolakan');
        $resShow->assertSee('https://wa.me/6281234567890');

        $resShowDiterima = $this->actingAs($this->admin)->get(route('pembayaran_sewa.show', $diterima->id));
        $resShowDiterima->assertOk();
        $resShowDiterima->assertSee('Kirim WA Konfirmasi');
    }
}
