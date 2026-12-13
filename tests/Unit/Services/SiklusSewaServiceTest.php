<?php

namespace Tests\Unit\Services;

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
use Tests\TestCase;

class SiklusSewaServiceTest extends TestCase
{
    use RefreshDatabase;

    private SiklusSewaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SiklusSewaService();
    }

    private function createSewa(array $overrides = []): Sewa
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni', 'is_active' => true]);
        $penghuni = Penghuni::create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Penghuni Uji',
            'nik'          => (string) fake()->unique()->numerify('320101##########'),
            'no_hp'        => '081234567890',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Uji',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => '2026-01-01',
            'status_pengajuan'  => 'disetujui',
        ]);

        return Sewa::create(array_merge([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ], $overrides));
    }

    public function test_generasi_siklus_bulanan_semester_dan_tahunan(): void
    {
        $sewaBulanan = $this->createSewa(['tanggal_mulai' => '2026-01-15', 'pola_bayar' => 'bulanan']);
        $cyclesB = $this->service->generateCycles($sewaBulanan, Carbon::parse('2026-02-10'));
        $this->assertCount(2, $cyclesB);
        $this->assertSame('2026-01-15', $cyclesB[0]['periode_mulai']);
        $this->assertSame('2026-02-14', $cyclesB[0]['periode_selesai']);
        $this->assertSame('2026-02-15', $cyclesB[1]['periode_mulai']);
        $this->assertSame('2026-03-14', $cyclesB[1]['periode_selesai']);

        $sewaSemester = $this->createSewa(['tanggal_mulai' => '2026-01-15', 'pola_bayar' => 'semester', 'harga_sewa' => 5500000]);
        $cyclesS = $this->service->generateCycles($sewaSemester, Carbon::parse('2026-02-10'));
        $this->assertCount(2, $cyclesS);
        $this->assertSame('2026-01-15', $cyclesS[0]['periode_mulai']);
        $this->assertSame('2026-07-14', $cyclesS[0]['periode_selesai']);
        $this->assertSame('2026-07-15', $cyclesS[1]['periode_mulai']);
        $this->assertSame('2027-01-14', $cyclesS[1]['periode_selesai']);

        $sewaTahunan = $this->createSewa(['tanggal_mulai' => '2026-01-15', 'pola_bayar' => 'tahunan', 'harga_sewa' => 10000000]);
        $cyclesT = $this->service->generateCycles($sewaTahunan, Carbon::parse('2026-02-10'));
        $this->assertCount(2, $cyclesT);
        $this->assertSame('2026-01-15', $cyclesT[0]['periode_mulai']);
        $this->assertSame('2027-01-14', $cyclesT[0]['periode_selesai']);
        $this->assertSame('2027-01-15', $cyclesT[1]['periode_mulai']);
        $this->assertSame('2028-01-14', $cyclesT[1]['periode_selesai']);
    }

    public function test_tanggal_31_menggunakan_jangkar_awal_addMonthsNoOverflow(): void
    {
        $sewa = $this->createSewa(['tanggal_mulai' => '2026-01-31', 'pola_bayar' => 'bulanan']);
        $cycles = $this->service->generateCycles($sewa, Carbon::parse('2026-04-05'));

        $this->assertCount(4, $cycles);
        $this->assertSame(['2026-01-31', '2026-02-27'], [$cycles[0]['periode_mulai'], $cycles[0]['periode_selesai']]);
        $this->assertSame(['2026-02-28', '2026-03-30'], [$cycles[1]['periode_mulai'], $cycles[1]['periode_selesai']]);
        $this->assertSame(['2026-03-31', '2026-04-29'], [$cycles[2]['periode_mulai'], $cycles[2]['periode_selesai']]);
        $this->assertSame(['2026-04-30', '2026-05-30'], [$cycles[3]['periode_mulai'], $cycles[3]['periode_selesai']]);
    }

    public function test_maksimal_satu_siklus_masa_depan_dan_kontrak_tanpa_tanggal_akhir(): void
    {
        $sewa = $this->createSewa([
            'tanggal_mulai'   => '2026-01-15',
            'tanggal_selesai' => null,
        ]);

        // Evaluasi 10 Feb: siklus 0 (15 Jan) sudah mulai, siklus 1 (15 Feb) = 1 siklus masa depan, siklus 2 tidak dibuat
        $cycles = $this->service->generateCycles($sewa, Carbon::parse('2026-02-10'));
        $this->assertCount(2, $cycles);
        $this->assertFalse($cycles[0]['is_masa_depan']);
        $this->assertTrue($cycles[1]['is_masa_depan']);
    }

    public function test_prioritas_tanggal_checkout_atas_tanggal_selesai_dan_tanpa_prorata(): void
    {
        // Kasus Early Checkout: tanggal_selesai 31 Des, checkout 10 Feb -> berhenti setelah siklus Feb
        $sewaEarly = $this->createSewa([
            'tanggal_mulai'    => '2026-01-01',
            'tanggal_selesai'  => '2026-12-31',
            'tanggal_checkout' => '2026-02-10',
            'harga_sewa'       => 1200000,
        ]);

        $cyclesEarly = $this->service->generateCycles($sewaEarly, Carbon::parse('2026-06-01'));
        $this->assertCount(2, $cyclesEarly);
        $this->assertSame('2026-02-01', $cyclesEarly[1]['periode_mulai']);
        $this->assertSame(1200000, $cyclesEarly[1]['kewajiban']); // Penuh tanpa prorata

        // Kasus Overstay: tanggal_selesai 31 Jan, checkout 5 Feb -> siklus Feb sudah dimulai & ditagih penuh
        $sewaOverstay = $this->createSewa([
            'tanggal_mulai'    => '2026-01-01',
            'tanggal_selesai'  => '2026-01-31',
            'tanggal_checkout' => '2026-02-05',
            'harga_sewa'       => 1200000,
        ]);

        $cyclesOverstay = $this->service->generateCycles($sewaOverstay, Carbon::parse('2026-03-01'));
        $this->assertCount(2, $cyclesOverstay);
        $this->assertSame('2026-02-01', $cyclesOverstay[1]['periode_mulai']);
        $this->assertSame(1200000, $cyclesOverstay[1]['kewajiban']);
    }

    public function test_validasi_siklus_isValidCycle(): void
    {
        $sewa = $this->createSewa(['tanggal_mulai' => '2026-01-15', 'pola_bayar' => 'bulanan']);
        $today = Carbon::parse('2026-02-10');

        $this->assertTrue($this->service->isValidCycle($sewa, '2026-01-15', '2026-02-14', $today));
        $this->assertTrue($this->service->isValidCycle($sewa, '2026-02-15', '2026-03-14', $today));
        // Tanggal geser 1 hari ditolak
        $this->assertFalse($this->service->isValidCycle($sewa, '2026-01-16', '2026-02-15', $today));
        // Siklus ke-3 (terlalu jauh di masa depan) ditolak
        $this->assertFalse($this->service->isValidCycle($sewa, '2026-03-15', '2026-04-14', $today));
    }

    public function test_seluruh_cabang_evaluasi_status_pembayaran(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sewa = $this->createSewa([
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
        ]);

        // Siklus 0 (15 Jan - 14 Feb): Lunas (nominal == kewajiban)
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-15',
            'periode_mulai'     => '2026-01-15',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // Siklus 1 (15 Feb - 14 Mar): Historis Kurang Bayar (< kewajiban)
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-02-15',
            'periode_mulai'     => '2026-02-15',
            'periode_selesai'   => '2026-03-14',
            'nominal'           => 750000,
            'status_verifikasi' => 'diterima',
        ]);

        // Siklus 2 (15 Mar - 14 Apr): Historis Kelebihan Bayar (> kewajiban)
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-03-15',
            'periode_mulai'     => '2026-03-15',
            'periode_selesai'   => '2026-04-14',
            'nominal'           => 1250000,
            'status_verifikasi' => 'diterima',
        ]);

        // Siklus 3 (15 Apr - 14 Mei): Menunggu Verifikasi
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-04-15',
            'periode_mulai'     => '2026-04-15',
            'periode_selesai'   => '2026-05-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'menunggu',
        ]);

        // Siklus 4 (15 Mei - 14 Jun): Ditolak
        PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-05-15',
            'periode_mulai'     => '2026-05-15',
            'periode_selesai'   => '2026-06-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'ditolak',
        ]);

        // Siklus 5 (15 Jun - 14 Jul): Historis Ambigu (mulai bergeser 1 hari ke 16 Jun, belum direkonsiliasi)
        $ambigu = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-06-16',
            'periode_mulai'     => '2026-06-16',
            'periode_selesai'   => '2026-07-14',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // Siklus 6 (15 Jul - 14 Agu): Belum bayar & terlambat (evaluasi 20 Jul) -> Menunggak (Terlambat 5 Hari)
        // Siklus 7 (15 Agu - 14 Sep): Masa depan (evaluasi 20 Jul < 15 Agu) -> Belum Bayar (Dalam Tempo)

        $eval = $this->service->evaluateContract($sewa, Carbon::parse('2026-07-20'));

        $this->assertSame(SiklusSewaService::STATUS_LUNAS, $eval[0]['status']);
        $this->assertSame(SiklusSewaService::STATUS_KURANG_BAYAR, $eval[1]['status']);
        $this->assertSame(250000, $eval[1]['kurang_bayar']);
        $this->assertSame(SiklusSewaService::STATUS_PERLU_PEMERIKSAAN, $eval[2]['status']);
        $this->assertSame('Kelebihan Pembayaran (Historis)', $eval[2]['sub_status']);
        $this->assertSame(SiklusSewaService::STATUS_MENUNGGU_VERIFIKASI, $eval[3]['status']);
        $this->assertSame(SiklusSewaService::STATUS_DITOLAK, $eval[4]['status']);
        $this->assertSame(SiklusSewaService::STATUS_PERLU_PEMERIKSAAN, $eval[5]['status']);
        $this->assertSame('Menunggak (Terlambat 5 Hari)', $eval[6]['status']);
        $this->assertSame(SiklusSewaService::STATUS_BELUM_BAYAR_DALAM_TEMPO, $eval[7]['status']);

        // Cek Jatuh Tempo Hari Ini (15 Jul 2026) untuk siklus 6
        $evalHariH = $this->service->evaluateContract($sewa->fresh(), Carbon::parse('2026-07-15'));
        $this->assertSame(SiklusSewaService::STATUS_JATUH_TEMPO_HARI_INI, $evalHariH[6]['status']);

        // Cek setelah pembayaran ambigu direkonsiliasi -> Siklus 5 menjadi Lunas (Terekonsiliasi Admin)
        RekonsiliasiPembayaran::create([
            'sewa_id'             => $sewa->id,
            'pembayaran_sewa_id'  => $ambigu->id,
            'siklus_mulai'        => '2026-06-15',
            'siklus_selesai'      => '2026-07-14',
            'catatan_pemeriksaan' => 'Cocok dengan pembayaran bulan Juni.',
            'diperiksa_oleh'      => $admin->id,
            'diperiksa_at'        => now(),
        ]);

        $evalAfter = $this->service->evaluateContract($sewa->fresh('pembayaran.rekonsiliasi'), Carbon::parse('2026-07-20'));
        $this->assertSame(SiklusSewaService::STATUS_LUNAS, $evalAfter[5]['status']);
        $this->assertTrue($evalAfter[5]['terekonsiliasi']);
    }
}
