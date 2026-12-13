<?php

namespace Tests\Feature\Pemilik;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\PengeluaranKos;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemilikDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private User $admin;
    private Sewa $sewa1;
    private Sewa $sewa2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        // Kamar 1 & Sewa 1
        $kamar1 = Kamar::factory()->create(['nomor_kamar' => 'K-101', 'status_kamar' => 'terisi']);
        $penghuniUser1 = User::factory()->create(['role' => 'penghuni']);
        $penghuni1 = Penghuni::create([
            'user_id'      => $penghuniUser1->id,
            'nama_lengkap' => 'Penghuni Satu',
            'nik'          => '3201011111110001',
            'no_hp'        => '08111111111',
        ]);
        $pengajuan1 = Pengajuan::create([
            'kamar_id'          => $kamar1->id,
            'nama_calon'        => 'Penghuni Satu',
            'no_hp'             => '08111111111',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewa1 = Sewa::create([
            'pengajuan_id'    => $pengajuan1->id,
            'kamar_id'        => $kamar1->id,
            'penghuni_id'     => $penghuni1->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 1000000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        // Kamar 2 & Sewa 2
        $kamar2 = Kamar::factory()->create(['nomor_kamar' => 'K-102', 'status_kamar' => 'tersedia']);
        $penghuniUser2 = User::factory()->create(['role' => 'penghuni']);
        $penghuni2 = Penghuni::create([
            'user_id'      => $penghuniUser2->id,
            'nama_lengkap' => 'Penghuni Dua',
            'nik'          => '3201012222220002',
            'no_hp'        => '08222222222',
        ]);
        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar2->id,
            'nama_calon'        => 'Penghuni Dua',
            'no_hp'             => '08222222222',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewa2 = Sewa::create([
            'pengajuan_id'    => $pengajuan2->id,
            'kamar_id'        => $kamar2->id,
            'penghuni_id'     => $penghuni2->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 800000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);
    }

    public function test_perhitungan_laba_rugi_hanya_menghitung_pemasukan_terealisasi(): void
    {
        // 1. Pembayaran Sewa DITERIMA (Masuk hitungan): Rp 1.000.000
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-01-05',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // 2. Pembayaran Sewa MENUNGGU (TIDAK BOLEH masuk hitungan): Rp 800.000
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa2->id,
            'tanggal_bayar'     => '2026-01-06',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 800000,
            'status_verifikasi' => 'menunggu',
        ]);

        // 3. Pembayaran Sewa DITOLAK (TIDAK BOLEH masuk hitungan): Rp 800.000
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa2->id,
            'tanggal_bayar'     => '2026-01-07',
            'periode_mulai'     => '2026-02-01',
            'periode_selesai'   => '2026-02-28',
            'nominal'           => 800000,
            'status_verifikasi' => 'ditolak',
        ]);

        // 4. Tagihan Listrik LUNAS (Masuk hitungan): Rp 150.000
        TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'tanggal_bayar'   => '2026-01-10',
            'status_tagihan'  => 'lunas',
        ]);

        // 5. Tagihan Listrik BELUM BAYAR (TIDAK BOLEH masuk hitungan): Rp 120.000
        TagihanListrik::create([
            'sewa_id'         => $this->sewa2->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 120000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        // 6. Tagihan Listrik MENUNGGU VERIFIKASI (TIDAK BOLEH masuk hitungan): Rp 130.000
        TagihanListrik::create([
            'sewa_id'         => $this->sewa2->id,
            'bulan'           => 2,
            'tahun'           => 2026,
            'nominal_tagihan' => 130000,
            'status_tagihan'  => 'menunggu_verifikasi',
        ]);

        // 7. Pengeluaran Kos: Rp 400.000
        PengeluaranKos::create([
            'user_id'    => $this->admin->id,
            'tanggal'    => '2026-01-15',
            'kategori'   => 'Kebersihan',
            'nominal'    => 400000,
            'keterangan' => 'Iuran sampah & token air',
        ]);

        // Ekspektasi:
        // Pemasukan Sewa = 1.000.000
        // Pemasukan Listrik = 150.000
        // Total Pemasukan = 1.150.000
        // Total Pengeluaran = 400.000
        // Laba Bersih = 1.150.000 - 400.000 = 750.000

        $response = $this->actingAs($this->pemilik)->get(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Dashboard Pemilik Kos');
        $response->assertSee('Rp 1.000.000'); // Sewa
        $response->assertSee('Rp 150.000');   // Listrik
        $response->assertSee('Rp 400.000');   // Pengeluaran
        $response->assertSee('Rp 750.000');   // Laba Bersih
        $response->assertSee('Surplus');

        // Pastikan angka yang belum diverifikasi TIDAK muncul sebagai total
        $response->assertDontSee('Rp 2.600.000'); // Total jika salah hitung sewa pending
        $response->assertDontSee('Rp 400.000 (listrik)');
    }

    public function test_filter_periode_bulan_dan_tahun_akurat(): void
    {
        // Transaksi Januari 2026
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-01-05',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // Transaksi Februari 2026
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-02-05',
            'periode_mulai'     => '2026-02-01',
            'periode_selesai'   => '2026-02-28',
            'nominal'           => 1200000,
            'status_verifikasi' => 'diterima',
        ]);

        // Filter ke Februari 2026
        $responseFeb = $this->actingAs($this->pemilik)->get(route('pemilik.laporan', [
            'tahun' => 2026,
            'bulan' => 2,
        ]));

        $responseFeb->assertOk();
        $responseFeb->assertSee('Rp 1.200.000');
        // Nominal Januari tidak boleh masuk ke ringkasan Februari
        $this->assertEquals(1200000, $responseFeb->viewData('totalSewa'));

        // Filter ke Semua Bulan 2026
        $responseAll = $this->actingAs($this->pemilik)->get(route('pemilik.laporan', [
            'tahun' => 2026,
            'bulan' => 'semua',
        ]));

        $responseAll->assertOk();
        $this->assertEquals(2200000, $responseAll->viewData('totalSewa'));
    }

    public function test_rekap_tren_12_bulan_lengkap_dan_bernilai_nol_jika_kosong(): void
    {
        $response = $this->actingAs($this->pemilik)->get(route('dashboard', ['tahun' => 2026]));

        $response->assertOk();
        $tren = $response->viewData('trenBulanan');

        $this->assertIsArray($tren);
        $this->assertCount(12, $tren);

        // Seluruh bulan 1..12 harus ada
        for ($m = 1; $m <= 12; $m++) {
            $this->assertArrayHasKey($m, $tren);
            $this->assertEquals(0, $tren[$m]['total_pemasukan']);
            $this->assertEquals(0, $tren[$m]['pengeluaran']);
            $this->assertEquals(0, $tren[$m]['laba_rugi']);
        }
    }

    public function test_pemilik_dapat_melihat_rekap_kamar_read_only(): void
    {
        $response = $this->actingAs($this->pemilik)->get(route('pemilik.kamar'));

        $response->assertOk();
        $response->assertSee('Rekapitulasi Data Kamar Kos');
        $response->assertSee('K-101');
        $response->assertSee('K-102');
        $response->assertSee('Penghuni Satu');

        // Pastikan tidak ada aksi manipulasi seperti form hapus atau tombol tambah kamar
        $response->assertDontSee('+ Tambah Kamar');
    }

    public function test_pemilik_dapat_melihat_rekap_penghuni_read_only(): void
    {
        $response = $this->actingAs($this->pemilik)->get(route('pemilik.penghuni'));

        $response->assertOk();
        $response->assertSee('Rekapitulasi Data Penghuni Kos');
        $response->assertSee('Penghuni Satu');
        $response->assertSee('Penghuni Dua');
        $response->assertSee('3201011111110001');

        // Pastikan tidak ada tombol aksi ubah/hapus operasional
        $response->assertDontSee('+ Tambah Penghuni');
    }

    public function test_tagihan_listrik_lunas_tanpa_tanggal_bayar_dikecualikan_dari_laba_rugi_dan_muncul_sebagai_catatan(): void
    {
        // Tagihan listrik historis lunas tetapi tanggal_bayar null
        TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 200000,
            'tanggal_bayar'   => null,
            'status_tagihan'  => 'lunas',
        ]);

        $response = $this->actingAs($this->pemilik)->get(route('pemilik.laporan', [
            'tahun' => 2026,
            'bulan' => 1,
        ]));

        $response->assertOk();
        // Pemasukan listrik harus 0 karena tidak ada tanggal bayar tercatat
        $this->assertEquals(0, $response->viewData('totalListrik'));
        $this->assertEquals(1, $response->viewData('listrikTanpaTanggalCount'));
        $this->assertEquals(200000, $response->viewData('listrikTanpaTanggalNominal'));
        $response->assertSee('Catatan Data Historis:');
        $response->assertSee('200.000');
    }

    public function test_transaksi_lintas_tahun_dan_bulan_tanpa_transaksi_akurat_secara_numerik(): void
    {
        // Transaksi 2025
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2025-12-25',
            'periode_mulai'     => '2025-12-01',
            'periode_selesai'   => '2025-12-31',
            'nominal'           => 900000,
            'status_verifikasi' => 'diterima',
        ]);
        PengeluaranKos::create([
            'user_id'    => $this->admin->id,
            'tanggal'    => '2025-12-28',
            'kategori'   => 'Operasional',
            'nominal'    => 100000,
            'keterangan' => 'Pengeluaran tahun lalu',
        ]);

        // Transaksi 2026
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-03-01',
            'periode_mulai'     => '2026-03-01',
            'periode_selesai'   => '2026-03-31',
            'nominal'           => 1000000,
            'status_verifikasi' => 'diterima',
        ]);

        // Laporan tahun 2025: harus hanya menghitung data 2025
        $resp2025 = $this->actingAs($this->pemilik)->get(route('pemilik.laporan', ['tahun' => 2025, 'bulan' => 'semua']));
        $resp2025->assertOk();
        $this->assertEquals(900000, $resp2025->viewData('totalSewa'));
        $this->assertEquals(100000, $resp2025->viewData('totalPengeluaran'));
        $this->assertEquals(800000, $resp2025->viewData('labaRugi'));

        // Laporan bulan kosong 2026 (misal bulan 4 / April yang belum ada transaksi)
        $respApril = $this->actingAs($this->pemilik)->get(route('pemilik.laporan', ['tahun' => 2026, 'bulan' => 4]));
        $respApril->assertOk();
        $this->assertEquals(0, $respApril->viewData('totalSewa'));
        $this->assertEquals(0, $respApril->viewData('totalListrik'));
        $this->assertEquals(0, $respApril->viewData('totalPengeluaran'));
        $this->assertEquals(0, $respApril->viewData('labaRugi'));
    }
}
