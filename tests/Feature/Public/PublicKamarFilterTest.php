<?php

namespace Tests\Feature\Public;

use App\Models\Kamar;
use App\Models\Pengajuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicKamarFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 1. Tanpa filter hanya kamar berstatus tersedia yang ditampilkan.
     */
    public function test_tanpa_filter_hanya_kamar_tersedia_yang_tampil(): void
    {
        $kamarTersedia = Kamar::factory()->create([
            'nomor_kamar'  => 'A101',
            'status_kamar' => 'tersedia',
        ]);

        $kamarTerisi = Kamar::factory()->create([
            'nomor_kamar'  => 'B202',
            'status_kamar' => 'terisi',
        ]);

        $kamarMaintenance = Kamar::factory()->create([
            'nomor_kamar'  => 'C303',
            'status_kamar' => 'maintenance',
        ]);

        $response = $this->get(route('public.kamar'));

        $response->assertStatus(200);
        $response->assertSee('A101');
        $response->assertDontSee('B202');
        $response->assertDontSee('C303');
    }

    /**
     * 2. Pencarian berdasarkan nomor kamar.
     */
    public function test_pencarian_berdasarkan_nomor_kamar(): void
    {
        Kamar::factory()->create(['nomor_kamar' => 'A101', 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'A102', 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'B201', 'status_kamar' => 'tersedia']);

        $response = $this->get(route('public.kamar', ['q' => 'A101']));

        $response->assertStatus(200);
        $response->assertSee('A101');
        $response->assertDontSee('A102');
        $response->assertDontSee('B201');
    }

    /**
     * 3. Pencarian berdasarkan tipe kamar.
     */
    public function test_pencarian_berdasarkan_tipe_kamar(): void
    {
        Kamar::factory()->create([
            'nomor_kamar'  => 'K-01',
            'tipe_kamar'   => 'VIP Suite AC',
            'status_kamar' => 'tersedia',
        ]);

        Kamar::factory()->create([
            'nomor_kamar'  => 'K-02',
            'tipe_kamar'   => 'Standar Non-AC',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar', ['q' => 'Suite']));

        $response->assertStatus(200);
        $response->assertSee('K-01');
        $response->assertSee('VIP Suite AC');
        $response->assertDontSee('K-02');
        $response->assertDontSee('Standar Non-AC');
    }

    /**
     * 4. Filter harga minimum.
     */
    public function test_filter_harga_minimum(): void
    {
        Kamar::factory()->create([
            'nomor_kamar'     => 'K-MURAH',
            'harga_per_bulan' => 700000,
            'status_kamar'    => 'tersedia',
        ]);

        Kamar::factory()->create([
            'nomor_kamar'     => 'K-MAHAL',
            'harga_per_bulan' => 1500000,
            'status_kamar'    => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar', ['harga_min' => 1000000]));

        $response->assertStatus(200);
        $response->assertSee('K-MAHAL');
        $response->assertDontSee('K-MURAH');
    }

    /**
     * 5. Filter harga maksimum.
     */
    public function test_filter_harga_maksimum(): void
    {
        Kamar::factory()->create([
            'nomor_kamar'     => 'K-MURAH',
            'harga_per_bulan' => 700000,
            'status_kamar'    => 'tersedia',
        ]);

        Kamar::factory()->create([
            'nomor_kamar'     => 'K-MAHAL',
            'harga_per_bulan' => 1500000,
            'status_kamar'    => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar', ['harga_max' => 1000000]));

        $response->assertStatus(200);
        $response->assertSee('K-MURAH');
        $response->assertDontSee('K-MAHAL');
    }

    /**
     * 6. Batas harga minimum dan maksimum bersifat inklusif.
     */
    public function test_batas_harga_minimum_dan_maksimum_bersifat_inklusif(): void
    {
        Kamar::factory()->create(['nomor_kamar' => 'K-500', 'harga_per_bulan' => 500000, 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'K-800', 'harga_per_bulan' => 800000, 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'K-1000', 'harga_per_bulan' => 1000000, 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'K-1500', 'harga_per_bulan' => 1500000, 'status_kamar' => 'tersedia']);

        $response = $this->get(route('public.kamar', [
            'harga_min' => 800000,
            'harga_max' => 1000000,
        ]));

        $response->assertStatus(200);
        // Kedua batas inklusif harus muncul
        $response->assertSee('K-800');
        $response->assertSee('K-1000');
        // Di luar batas tidak boleh muncul
        $response->assertDontSee('K-500');
        $response->assertDontSee('K-1500');
    }

    /**
     * 7. Filter status kamar (tersedia, terisi, maintenance, semua).
     */
    public function test_filter_status_kamar(): void
    {
        Kamar::factory()->create(['nomor_kamar' => 'K-TERSEDIA', 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'K-TERISI', 'status_kamar' => 'terisi']);
        Kamar::factory()->create(['nomor_kamar' => 'K-PERBAIKAN', 'status_kamar' => 'maintenance']);

        // Filter Terisi
        $resTerisi = $this->get(route('public.kamar', ['status' => 'terisi']));
        $resTerisi->assertStatus(200);
        $resTerisi->assertSee('K-TERISI');
        $resTerisi->assertDontSee('K-TERSEDIA');
        $resTerisi->assertDontSee('K-PERBAIKAN');
        $resTerisi->assertSee('Kamar Sedang Terisi');

        // Filter Maintenance
        $resMaint = $this->get(route('public.kamar', ['status' => 'maintenance']));
        $resMaint->assertStatus(200);
        $resMaint->assertSee('K-PERBAIKAN');
        $resMaint->assertDontSee('K-TERSEDIA');
        $resMaint->assertDontSee('K-TERISI');
        $resMaint->assertSee('Sedang Dalam Perbaikan');

        // Filter Semua Status
        $resSemua = $this->get(route('public.kamar', ['status' => 'semua']));
        $resSemua->assertStatus(200);
        $resSemua->assertSee('K-TERSEDIA');
        $resSemua->assertSee('K-TERISI');
        $resSemua->assertSee('K-PERBAIKAN');
    }

    /**
     * 8. Kombinasi pencarian kata kunci dan beberapa filter.
     */
    public function test_kombinasi_pencarian_dan_beberapa_filter(): void
    {
        // Cocok dengan semua kriteria
        Kamar::factory()->create([
            'nomor_kamar'     => 'A-101',
            'tipe_kamar'      => 'VIP Deluxe',
            'harga_per_bulan' => 1000000,
            'status_kamar'    => 'tersedia',
        ]);

        // Harga di luar rentang
        Kamar::factory()->create([
            'nomor_kamar'     => 'A-102',
            'tipe_kamar'      => 'VIP Deluxe',
            'harga_per_bulan' => 2000000,
            'status_kamar'    => 'tersedia',
        ]);

        // Tipe tidak cocok
        Kamar::factory()->create([
            'nomor_kamar'     => 'A-103',
            'tipe_kamar'      => 'Ekonomi',
            'harga_per_bulan' => 1000000,
            'status_kamar'    => 'tersedia',
        ]);

        // Status tidak cocok
        Kamar::factory()->create([
            'nomor_kamar'     => 'A-104',
            'tipe_kamar'      => 'VIP Deluxe',
            'harga_per_bulan' => 1000000,
            'status_kamar'    => 'terisi',
        ]);

        $response = $this->get(route('public.kamar', [
            'q'         => 'VIP',
            'harga_min' => 800000,
            'harga_max' => 1200000,
            'status'    => 'tersedia',
        ]));

        $response->assertStatus(200);
        $response->assertSee('A-101');
        $response->assertDontSee('A-102');
        $response->assertDontSee('A-103');
        $response->assertDontSee('A-104');
    }

    /**
     * 9. Reset filter kembali ke kondisi default.
     */
    public function test_reset_filter_kembali_ke_kondisi_default(): void
    {
        Kamar::factory()->create(['nomor_kamar' => 'K-DEF', 'status_kamar' => 'tersedia']);
        Kamar::factory()->create(['nomor_kamar' => 'K-OCC', 'status_kamar' => 'terisi']);

        // Request dengan filter status terisi
        $filtered = $this->get(route('public.kamar', ['status' => 'terisi']));
        $filtered->assertSee('K-OCC');
        $filtered->assertDontSee('K-DEF');

        // Request reset (bersih tanpa query string)
        $reset = $this->get(route('public.kamar'));
        $reset->assertSee('K-DEF');
        $reset->assertDontSee('K-OCC');
    }

    /**
     * 10. Pagination menampilkan maksimal 9 kamar per halaman.
     */
    public function test_pagination_menampilkan_maksimal_9_kamar(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            Kamar::factory()->create([
                'nomor_kamar'  => sprintf('K-%02d', $i),
                'status_kamar' => 'tersedia',
            ]);
        }

        $response = $this->get(route('public.kamar'));

        $response->assertStatus(200);
        // Halaman 1 menampilkan K-01 sampai K-09
        $response->assertSee('K-01');
        $response->assertSee('K-09');
        // K-10 berada di halaman 2
        $response->assertDontSee('K-10');
    }

    /**
     * 11. Parameter pencarian tetap dipertahankan ketika berpindah halaman.
     */
    public function test_parameter_pencarian_tetap_dipertahankan_ketika_berpindah_halaman(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Kamar::factory()->create([
                'nomor_kamar'  => sprintf('VIP-%02d', $i),
                'tipe_kamar'   => 'VIP Premium',
                'status_kamar' => 'tersedia',
            ]);
        }

        $response = $this->get(route('public.kamar', ['q' => 'VIP', 'page' => 2]));

        $response->assertStatus(200);
        // Halaman 2 memuat VIP-10
        $response->assertSee('VIP-10');

        // Tautan pagination memuat query parameter q=VIP
        $content = $response->getContent();
        $this->assertStringContainsString('q=VIP', $content);
    }

    /**
     * 12. Empty state ketika tidak ditemukan kamar.
     */
    public function test_empty_state_ketika_tidak_ditemukan_kamar(): void
    {
        Kamar::factory()->create([
            'nomor_kamar'  => 'A101',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar', ['q' => 'KAMAR_TIDAK_ADA_XYZ']));

        $response->assertStatus(200);
        $response->assertSee('Tidak Ada Kamar yang Sesuai');
        $response->assertSee('Reset Filter');
        $response->assertDontSee('A101');
    }

    /**
     * 13. Parameter filter tidak valid ditangani dengan aman.
     */
    public function test_parameter_filter_tidak_valid_ditangani_dengan_aman(): void
    {
        Kamar::factory()->create([
            'nomor_kamar'     => 'K-SAFE',
            'harga_per_bulan' => 1000000,
            'status_kamar'    => 'tersedia',
        ]);

        Kamar::factory()->create([
            'nomor_kamar'     => 'K-TERISI-SAFE',
            'harga_per_bulan' => 1000000,
            'status_kamar'    => 'terisi',
        ]);

        // Kasus 1: harga_min lebih besar dari harga_max (otomatis di-swap oleh controller)
        $responseSwap = $this->get(route('public.kamar', [
            'harga_min' => 1500000,
            'harga_max' => 800000,
        ]));
        $responseSwap->assertStatus(200);
        $responseSwap->assertSee('K-SAFE');

        // Pastikan input form dan chip filter menampilkan nilai yang sudah dinormalisasi (bukan nilai terbalik)
        $responseSwap->assertSee('value="800000"', false);
        $responseSwap->assertSee('value="1500000"', false);
        $responseSwap->assertSee('Min: Rp 800.000');
        $responseSwap->assertSee('Maks: Rp 1.500.000');
        $responseSwap->assertDontSee('Min: Rp 1.500.000');
        $responseSwap->assertDontSee('Maks: Rp 800.000');

        // Kasus 2: status tidak valid / injection attempt (fallback aman ke status tersedia)
        $responseStatus = $this->get(route('public.kamar', [
            'status' => 'INVALID_STATUS_XYZ',
        ]));
        $responseStatus->assertStatus(200);
        $responseStatus->assertSee('K-SAFE');
        $responseStatus->assertDontSee('K-TERISI-SAFE');

        // Kasus 3: nilai harga non-numerik (ditangani aman tanpa crash)
        $responseNonNumeric = $this->get(route('public.kamar', [
            'harga_min' => 'bukan_angka',
            'harga_max' => 'juga_bukan_angka',
        ]));
        $responseNonNumeric->assertStatus(200);
        $responseNonNumeric->assertSee('K-SAFE');
    }

    /**
     * 14. Pengajuan sewa kamar tidak tersedia tetap ditolak oleh server.
     */
    public function test_pengajuan_sewa_kamar_tidak_tersedia_tetap_ditolak_oleh_server(): void
    {
        $kamarTerisi = Kamar::factory()->create([
            'nomor_kamar'  => 'TERISI-01',
            'status_kamar' => 'terisi',
        ]);

        $kamarMaint = Kamar::factory()->create([
            'nomor_kamar'  => 'MAINT-01',
            'status_kamar' => 'maintenance',
        ]);

        // Coba ajukan kamar yang sedang terisi
        $responseTerisi = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'      => $kamarTerisi->id,
            'nama_calon'    => 'Calon Pelanggar',
            'no_hp'         => '081234567890',
            'email'         => 'pelanggar@test.com',
            'rencana_masuk' => now()->addDays(2)->toDateString(),
        ]);

        $responseTerisi->assertSessionHasErrors('kamar_id');
        $this->assertDatabaseMissing('pengajuan', ['kamar_id' => $kamarTerisi->id]);

        // Coba ajukan kamar yang sedang maintenance
        $responseMaint = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'      => $kamarMaint->id,
            'nama_calon'    => 'Calon Pelanggar 2',
            'no_hp'         => '081234567891',
            'email'         => 'pelanggar2@test.com',
            'rencana_masuk' => now()->addDays(2)->toDateString(),
        ]);

        $responseMaint->assertSessionHasErrors('kamar_id');
        $this->assertDatabaseMissing('pengajuan', ['kamar_id' => $kamarMaint->id]);
    }
}
