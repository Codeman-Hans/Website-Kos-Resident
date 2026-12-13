<?php

namespace Tests\Feature\Public;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicKamarDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 1. Pengunjung dapat membuka halaman detail kamar tersedia.
     */
    public function test_pengunjung_dapat_membuka_halaman_detail_kamar_tersedia(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'A101',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('Detail Kamar');
        $response->assertSee('A101');
    }

    /**
     * 2. Halaman menampilkan nomor kamar.
     */
    public function test_halaman_menampilkan_nomor_kamar(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'B205',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('Kamar B205');
    }

    /**
     * 3. Halaman menampilkan tipe kamar.
     */
    public function test_halaman_menampilkan_tipe_kamar(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'C301',
            'tipe_kamar'   => 'VIP Executive Suite',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('VIP Executive Suite');
    }

    /**
     * 4. Halaman menampilkan harga sewa.
     */
    public function test_halaman_menampilkan_harga_sewa(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'     => 'D401',
            'harga_per_bulan' => 1750000,
            'status_kamar'    => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('1.750.000');
    }

    /**
     * 5. Halaman menampilkan fasilitas.
     */
    public function test_halaman_menampilkan_fasilitas(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'E501',
            'fasilitas'    => 'AC Dingin, WiFi 100Mbps, Kamar Mandi Dalam',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('AC Dingin');
        $response->assertSee('WiFi 100Mbps');
        $response->assertSee('Kamar Mandi Dalam');
    }

    /**
     * 6. Halaman kamar terisi dapat dibuka tanpa membocorkan identitas penghuni.
     */
    public function test_halaman_kamar_terisi_dapat_dibuka_tanpa_membocorkan_identitas_penghuni(): void
    {
        $userPenghuni = User::factory()->create([
            'nama' => 'Rahasia Pribadi Nama Penghuni',
            'role' => 'penghuni',
        ]);

        $penghuni = Penghuni::factory()->create([
            'user_id'      => $userPenghuni->id,
            'nama_lengkap' => 'Rahasia Pribadi Nama Penghuni',
        ]);

        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'OCC-101',
            'status_kamar' => 'terisi',
        ]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Rahasia Pribadi Nama Penghuni',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->subMonth()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->subMonth()->toDateString(),
            'tanggal_selesai' => null,
            'harga_sewa'      => 1000000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('OCC-101');
        $response->assertSee('Terisi');
        // Pastikan nama penghuni tidak bocor ke publik
        $response->assertDontSee('Rahasia Pribadi Nama Penghuni');
    }

    /**
     * 7. Halaman kamar pemeliharaan dapat dibuka dengan status benar.
     */
    public function test_halaman_kamar_pemeliharaan_dapat_dibuka_dengan_status_benar(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'MNT-101',
            'status_kamar' => 'maintenance',
        ]);

        $response = $this->get(route('public.kamar.detail', $kamar->id));

        $response->assertStatus(200);
        $response->assertSee('MNT-101');
        $response->assertSee('Dalam Perbaikan');
        $response->assertSee('Sedang Dalam Perbaikan');
    }

    /**
     * 8. ID kamar tidak ditemukan menghasilkan HTTP 404.
     */
    public function test_id_kamar_tidak_ditemukan_menghasilkan_http_404(): void
    {
        $response = $this->get('/detail-kamar/999999');

        $response->assertStatus(404);
    }

    /**
     * 9. Tombol pengajuan hanya tersedia untuk kamar tersedia.
     */
    public function test_tombol_pengajuan_hanya_tersedia_untuk_kamar_tersedia(): void
    {
        $kamarTersedia = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $kamarTerisi   = Kamar::factory()->create(['status_kamar' => 'terisi']);

        // Pada kamar tersedia: ada tombol link Ajukan Sewa
        $resTersedia = $this->get(route('public.kamar.detail', $kamarTersedia->id));
        $resTersedia->assertStatus(200);
        $resTersedia->assertSee('Ajukan Sewa Kamar Ini');
        $resTersedia->assertSee(route('public.pengajuan.form', ['kamar' => $kamarTersedia->id]));

        // Pada kamar terisi: tombol disabled dan tidak ada link ke form pengajuan
        $resTerisi = $this->get(route('public.kamar.detail', $kamarTerisi->id));
        $resTerisi->assertStatus(200);
        $resTerisi->assertSee('Kamar Sedang Terisi');
        $resTerisi->assertSee('disabled');
        $resTerisi->assertDontSee(route('public.pengajuan.form', ['kamar' => $kamarTerisi->id]));
    }

    /**
     * 10. Tautan Lihat Detail pada katalog mengarah ke route benar.
     */
    public function test_tautan_lihat_detail_pada_katalog_mengarah_ke_route_benar(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'K-DETAIL-TEST',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.kamar'));

        $response->assertStatus(200);
        $response->assertSee('K-DETAIL-TEST');
        $response->assertSee('Lihat Detail');
        $response->assertSee(route('public.kamar.detail', $kamar->id));
    }

    /**
     * 11. Route detail publik tidak mengganggu route detail admin.
     */
    public function test_route_detail_publik_tidak_mengganggu_route_detail_admin(): void
    {
        $admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'K-ADM-TEST',
            'status_kamar' => 'tersedia',
        ]);

        // 1. Tamu ditolak saat mengakses route admin kamar.show (/kamar/{kamar})
        $resTamuAdminRoute = $this->get(route('kamar.show', $kamar->id));
        $resTamuAdminRoute->assertRedirect(route('login'));

        // 2. Tamu dapat mengakses route detail publik (/detail-kamar/{kamar})
        $resTamuPublicRoute = $this->get(route('public.kamar.detail', $kamar->id));
        $resTamuPublicRoute->assertStatus(200);
        $resTamuPublicRoute->assertSee('K-ADM-TEST');

        // 3. Admin dapat membuka route admin kamar.show (/kamar/{kamar})
        $resAdmin = $this->actingAs($admin)->get(route('kamar.show', $kamar->id));
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('Detail Kamar');
        $resAdmin->assertSee(route('kamar.edit', $kamar->id));
    }

    /**
     * 12. Pengunjung tetap tidak dapat mengajukan kamar yang sudah terisi atau pemeliharaan melalui request langsung.
     */
    public function test_pengunjung_tetap_tidak_dapat_mengajukan_kamar_terisi_atau_pemeliharaan_langsung(): void
    {
        $kamarTerisi = Kamar::factory()->create(['status_kamar' => 'terisi']);
        $kamarMaint  = Kamar::factory()->create(['status_kamar' => 'maintenance']);

        // Request langsung untuk kamar terisi
        $resTerisi = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamarTerisi->id,
            'nama_calon' => 'Calon Ditolak',
            'no_hp'      => '081234567890',
        ]);
        $resTerisi->assertSessionHasErrors('kamar_id');
        $this->assertDatabaseMissing('pengajuan', ['kamar_id' => $kamarTerisi->id]);

        // Request langsung untuk kamar maintenance
        $resMaint = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamarMaint->id,
            'nama_calon' => 'Calon Ditolak 2',
            'no_hp'      => '081234567891',
        ]);
        $resMaint->assertSessionHasErrors('kamar_id');
        $this->assertDatabaseMissing('pengajuan', ['kamar_id' => $kamarMaint->id]);
    }
}
