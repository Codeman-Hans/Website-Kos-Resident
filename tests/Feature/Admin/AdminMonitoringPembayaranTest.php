<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\RekonsiliasiPembayaran;
use App\Models\Sewa;
use App\Models\User;
use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminMonitoringPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniUser;
    private User $pemilikUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nama'                  => 'Admin Utama',
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->penghuniUser = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
            'password'              => bcrypt('RahasiaPenghuni99!'),
        ]);

        $this->pemilikUser = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createSewa(array $sewaOverrides = [], string $noHp = '081234567890'): Sewa
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'B' . fake()->unique()->numberBetween(10, 99), 'status_kamar' => 'terisi']);
        $penghuni = Penghuni::create([
            'user_id'      => $this->penghuniUser->id,
            'nama_lengkap' => 'Siti Aminah',
            'nik'          => '3201' . fake()->unique()->numerify('############'),
            'no_hp'        => $noHp,
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'            => $kamar->id,
            'nama_calon'          => $penghuni->nama_lengkap,
            'no_hp'               => $noHp ?: '081200000000',
            'tanggal_pengajuan'   => '2026-01-01',
            'status_pengajuan'    => 'disetujui',
            'kode_pengajuan_hash' => hash('sha256', 'SECRET-TRACK-CODE-XYZ'),
        ]);

        return Sewa::create(array_merge([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ], $sewaOverrides));
    }

    public function test_admin_dapat_membuka_halaman_monitoring_dan_non_admin_ditolak_403(): void
    {
        $this->createSewa();

        $this->actingAs($this->admin)->get(route('monitoring.pembayaran'))->assertOk();
        $this->actingAs($this->penghuniUser)->get(route('monitoring.pembayaran'))->assertForbidden();
        $this->actingAs($this->pemilikUser)->get(route('monitoring.pembayaran'))->assertForbidden();
    }

    public function test_tampilan_monitoring_menampilkan_status_siklus_tanggal_31_dan_maksimal_satu_masa_depan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-10'));

        $sewa = $this->createSewa([
            'tanggal_mulai' => '2026-01-31',
            'pola_bayar'    => 'bulanan',
            'harga_sewa'    => 1000000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('monitoring.pembayaran'));

        $response->assertOk();
        // Siklus 0: 31 Jan - 27 Feb (Menunggak Terlambat 10 Hari)
        $response->assertSee('31 Jan 2026');
        $response->assertSee('27 Feb 2026');
        $response->assertSee('Menunggak (Terlambat 10 Hari)');
        // Siklus 1 (maks 1 masa depan): 28 Feb - 30 Mar (Belum Bayar (Dalam Tempo))
        $response->assertSee('28 Feb 2026');
        $response->assertSee('30 Mar 2026');
        $response->assertSee(SiklusSewaService::STATUS_BELUM_BAYAR_DALAM_TEMPO);
        // Siklus 2 (31 Mar) tidak boleh muncul
        $response->assertDontSee('31 Mar 2026');
    }

    public function test_batas_akhir_kontrak_checkout_dan_kelebihan_pembayaran_historis(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-01'));

        $sewa = $this->createSewa([
            'tanggal_mulai'    => '2026-01-01',
            'tanggal_selesai'  => '2026-12-31',
            'tanggal_checkout' => '2026-02-10',
            'status_sewa'      => 'selesai',
            'harga_sewa'       => 1000000,
        ]);

        // Pembayaran historis melebihi kewajiban pada siklus 0
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-01',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 1500000,
            'status_verifikasi' => 'diterima',
        ]);

        $response = $this->actingAs($this->admin)->get(route('monitoring.pembayaran'));

        $response->assertOk();
        // Kelebihan pembayaran historis -> Perlu Pemeriksaan Admin (tidak Lunas, tanpa carry-over)
        $response->assertSee(SiklusSewaService::STATUS_PERLU_PEMERIKSAAN);
        $response->assertSee('Kelebihan Pembayaran (Historis)');
        // Siklus 1 (Feb) ada karena <= checkout 10 Feb
        $response->assertSee('01 Feb 2026');
        // Siklus 2 (Mar) tidak boleh dibuat karena > checkout 10 Feb
        $response->assertDontSee('01 Mar 2026');
    }

    public function test_admin_dapat_merekonsiliasi_pembayaran_historis_tanpa_mengubah_transaksi_asli(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01'));

        $sewa = $this->createSewa(['tanggal_mulai' => '2026-01-15']);

        $historis = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-16',
            'periode_mulai'     => '2026-01-16',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        $response = $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis->id), [
            'sewa_id'             => $sewa->id,
            'siklus_mulai'        => '2026-01-15',
            'siklus_selesai'      => '2026-02-14',
            'catatan_pemeriksaan' => 'Transfer telat 1 hari, cocok untuk siklus Januari.',
        ]);

        $response->assertRedirect(route('monitoring.pembayaran'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('rekonsiliasi_pembayaran', [
            'sewa_id'             => $sewa->id,
            'pembayaran_sewa_id'  => $historis->id,
            'catatan_pemeriksaan' => 'Transfer telat 1 hari, cocok untuk siklus Januari.',
            'diperiksa_oleh'      => $this->admin->id,
        ]);

        $rek = RekonsiliasiPembayaran::where('pembayaran_sewa_id', $historis->id)->firstOrFail();
        $this->assertSame('2026-01-15', $rek->siklus_mulai->toDateString());
        $this->assertSame('2026-02-14', $rek->siklus_selesai->toDateString());

        // Transaksi asli pada pembayaran_sewa tidak berubah sama sekali
        $freshHist = $historis->fresh();
        $this->assertSame('2026-01-16', $freshHist->periode_mulai);
        $this->assertSame('2026-02-14', $freshHist->periode_selesai);
        $this->assertSame(1000000, (int) $freshHist->nominal);
    }

    public function test_rekonsiliasi_ditolak_jika_ada_pembayaran_exact_match_aktif_atau_rekonsiliasi_lain_atau_siklus_tidak_valid(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01'));

        $sewa = $this->createSewa(['tanggal_mulai' => '2026-01-15']);

        // Siklus 0 sudah punya pembayaran exact match aktif
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-15',
            'periode_mulai'     => '2026-01-15',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // Siklus 1 sudah direkonsiliasi oleh pembayaran historis lain
        $historis1 = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-02-16',
            'periode_mulai'     => '2026-02-16',
            'periode_selesai'   => '2026-03-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);
        RekonsiliasiPembayaran::create([
            'sewa_id'             => $sewa->id,
            'pembayaran_sewa_id'  => $historis1->id,
            'siklus_mulai'        => '2026-02-15',
            'siklus_selesai'      => '2026-03-14',
            'catatan_pemeriksaan' => 'Rekonsiliasi pertama.',
            'diperiksa_oleh'      => $this->admin->id,
            'diperiksa_at'        => now(),
        ]);

        $historis2 = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-02-17',
            'periode_mulai'     => '2026-02-17',
            'periode_selesai'   => '2026-03-13',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // 1. Bentrok dengan exact match di siklus 0
        $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis2->id), [
            'siklus_mulai'        => '2026-01-15',
            'siklus_selesai'      => '2026-02-14',
            'catatan_pemeriksaan' => 'Coba bentrok exact match.',
        ])->assertSessionHasErrors('siklus_mulai');

        // 2. Bentrok dengan rekonsiliasi lain di siklus 1
        $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis2->id), [
            'siklus_mulai'        => '2026-02-15',
            'siklus_selesai'      => '2026-03-14',
            'catatan_pemeriksaan' => 'Coba bentrok rekonsiliasi lain.',
        ])->assertSessionHasErrors('siklus_mulai');

        // 3. Siklus tidak valid
        $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis2->id), [
            'siklus_mulai'        => '2026-01-20',
            'siklus_selesai'      => '2026-02-19',
            'catatan_pemeriksaan' => 'Siklus ngawur.',
        ])->assertSessionHasErrors('siklus_mulai');

        $this->assertDatabaseMissing('rekonsiliasi_pembayaran', ['pembayaran_sewa_id' => $historis2->id]);
    }

    public function test_koreksi_rekonsiliasi_menambahkan_riwayat_append_only_tanpa_mengubah_transaksi_asli(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-01'));

        $sewa = $this->createSewa(['tanggal_mulai' => '2026-01-15']);
        $historis = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-20',
            'periode_mulai'     => '2026-01-20',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // Pemetaan awal ke siklus 0 (15 Jan - 14 Feb)
        $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis->id), [
            'siklus_mulai'        => '2026-01-15',
            'siklus_selesai'      => '2026-02-14',
            'catatan_pemeriksaan' => 'Pemetaan awal.',
        ])->assertRedirect(route('monitoring.pembayaran'));

        // Koreksi ke-1 ke siklus 1 (15 Feb - 14 Mar)
        $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis->id), [
            'siklus_mulai'        => '2026-02-15',
            'siklus_selesai'      => '2026-03-14',
            'catatan_pemeriksaan' => 'Koreksi pertama ke bulan Februari.',
        ])->assertRedirect(route('monitoring.pembayaran'));

        // Koreksi ke-2 ke siklus 2 (15 Mar - 14 Apr)
        $this->actingAs($this->admin)->post(route('monitoring.rekonsiliasi', $historis->id), [
            'siklus_mulai'        => '2026-03-15',
            'siklus_selesai'      => '2026-04-14',
            'catatan_pemeriksaan' => 'Koreksi kedua ke bulan Maret.',
        ])->assertRedirect(route('monitoring.pembayaran'));

        $this->assertSame(1, RekonsiliasiPembayaran::where('pembayaran_sewa_id', $historis->id)->count());

        $rek = RekonsiliasiPembayaran::where('pembayaran_sewa_id', $historis->id)->first();
        $this->assertSame('2026-03-15', $rek->siklus_mulai->toDateString());
        $this->assertSame('2026-04-14', $rek->siklus_selesai->toDateString());
        $this->assertCount(2, $rek->riwayat_koreksi);
        $this->assertSame(1, $rek->riwayat_koreksi[0]['koreksi_ke']);
        $this->assertSame('2026-01-15', $rek->riwayat_koreksi[0]['siklus_sebelumnya']['siklus_mulai']);
        $this->assertSame('2026-02-15', $rek->riwayat_koreksi[0]['siklus_baru']['siklus_mulai']);
        $this->assertSame(2, $rek->riwayat_koreksi[1]['koreksi_ke']);
        $this->assertSame('2026-02-15', $rek->riwayat_koreksi[1]['siklus_sebelumnya']['siklus_mulai']);
        $this->assertSame('2026-03-15', $rek->riwayat_koreksi[1]['siklus_baru']['siklus_mulai']);
        $this->assertSame('Koreksi kedua ke bulan Maret.', $rek->riwayat_koreksi[1]['alasan_koreksi']);

        // Transaksi asli tetap utuh
        $this->assertSame('2026-01-20', $historis->fresh()->periode_mulai);
    }

    public function test_kegagalan_transaksi_rekonsiliasi_tidak_meninggalkan_data_parsial(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01'));

        $sewa = $this->createSewa(['tanggal_mulai' => '2026-01-15']);
        $historis = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-16',
            'periode_mulai'     => '2026-01-16',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        DB::statement('CREATE TRIGGER fail_insert_rekonsiliasi BEFORE INSERT ON rekonsiliasi_pembayaran BEGIN SELECT RAISE(ABORT, "Simulasi gagal insert"); END;');

        try {
            try {
                $this->withoutExceptionHandling()
                    ->actingAs($this->admin)
                    ->post(route('monitoring.rekonsiliasi', $historis->id), [
                        'siklus_mulai'        => '2026-01-15',
                        'siklus_selesai'      => '2026-02-14',
                        'catatan_pemeriksaan' => 'Harus gagal.',
                    ]);
            } catch (\Throwable) {
                // Diharapkan gagal
            }
        } finally {
            DB::statement('DROP TRIGGER IF EXISTS fail_insert_rekonsiliasi');
        }

        $this->assertDatabaseCount('rekonsiliasi_pembayaran', 0);
    }

    public function test_tautan_whatsapp_aman_dan_tidak_muncul_jika_nomor_tidak_valid(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-20'));

        // Kontrak dengan nomor valid -> link WA muncul dan bebas rahasia
        $this->createSewa(['tanggal_mulai' => '2026-01-15'], '081234567890');
        $resValid = $this->actingAs($this->admin)->get(route('monitoring.pembayaran'));
        $resValid->assertOk();
        $resValid->assertSee('https://wa.me/6281234567890');
        $resValid->assertDontSee('RahasiaPenghuni99');
        $resValid->assertDontSee('SECRET-TRACK-CODE-XYZ');

        // Kontrak kedua dengan nomor tidak valid -> tidak boleh menghasilkan wa.me
        $kamar2 = Kamar::factory()->create(['nomor_kamar' => 'C99', 'status_kamar' => 'terisi']);
        $user2 = User::factory()->create(['role' => 'penghuni', 'is_active' => true]);
        $penghuni2 = Penghuni::create([
            'user_id'      => $user2->id,
            'nama_lengkap' => 'Tanpa Nomor',
            'nik'          => '3201010101018888',
            'no_hp'        => '123',
        ]);
        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar2->id,
            'nama_calon'        => 'Tanpa Nomor',
            'no_hp'             => '123',
            'tanggal_pengajuan' => '2026-01-01',
            'status_pengajuan'  => 'disetujui',
        ]);
        Sewa::create([
            'pengajuan_id'  => $pengajuan2->id,
            'kamar_id'      => $kamar2->id,
            'penghuni_id'   => $penghuni2->id,
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);

        $resInvalid = $this->actingAs($this->admin)->get(route('monitoring.pembayaran'));
        $resInvalid->assertDontSee('https://wa.me/123');
        $resInvalid->assertDontSee('https://wa.me/62123');
    }
}
