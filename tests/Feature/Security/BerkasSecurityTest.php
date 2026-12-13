<?php

namespace Tests\Feature\Security;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerkasSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pemilik;
    private User $penghuniUser1;
    private User $penghuniUser2;
    private Sewa $sewa1;
    private Sewa $sewa2;
    private PembayaranSewa $pembayaran1;
    private TagihanListrik $tagihan1;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        // Penghuni 1
        $this->penghuniUser1 = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $kamar1 = Kamar::factory()->create(['nomor_kamar' => 'K-SEC1']);
        $penghuni1 = Penghuni::create([
            'user_id'      => $this->penghuniUser1->id,
            'nama_lengkap' => 'Penghuni Pertama',
            'nik'          => '3201019999990011',
            'no_hp'        => '081234567811',
        ]);
        $pengajuan1 = Pengajuan::create([
            'kamar_id'          => $kamar1->id,
            'nama_calon'        => 'Penghuni Pertama',
            'no_hp'             => '081234567811',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewa1 = Sewa::create([
            'pengajuan_id'    => $pengajuan1->id,
            'kamar_id'        => $kamar1->id,
            'penghuni_id'     => $penghuni1->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 800000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        // Simpan file bukti sewa 1 di disk privat 'local'
        $fileSewa = UploadedFile::fake()->image('bukti_sewa1.jpg');
        $pathSewa = $fileSewa->store('bukti-transfer', 'local');

        $this->pembayaran1 = PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-01-02',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 800000,
            'bukti_transfer'    => $pathSewa,
            'status_verifikasi' => 'menunggu',
        ]);

        // Simpan file bukti listrik 1 di disk privat 'local'
        $fileListrik = UploadedFile::fake()->image('bukti_listrik1.png');
        $pathListrik = $fileListrik->store('bukti-transfer', 'local');

        $this->tagihan1 = TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 125000,
            'bukti_transfer'  => $pathListrik,
            'status_tagihan'  => 'menunggu_verifikasi',
        ]);

        // Penghuni 2
        $this->penghuniUser2 = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $kamar2 = Kamar::factory()->create(['nomor_kamar' => 'K-SEC2']);
        $penghuni2 = Penghuni::create([
            'user_id'      => $this->penghuniUser2->id,
            'nama_lengkap' => 'Penghuni Kedua',
            'nik'          => '3201019999990022',
            'no_hp'        => '081234567822',
        ]);
        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar2->id,
            'nama_calon'        => 'Penghuni Kedua',
            'no_hp'             => '081234567822',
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

    public function test_akses_berkas_tanpa_login_dialihkan_ke_login(): void
    {
        $responseSewa = $this->get(route('berkas.bukti-sewa', $this->pembayaran1->id));
        $responseSewa->assertRedirect(route('login'));

        $responseListrik = $this->get(route('berkas.bukti-listrik', $this->tagihan1->id));
        $responseListrik->assertRedirect(route('login'));
    }

    public function test_admin_dan_pemilik_dapat_mengakses_berkas_bukti_sewa_dan_listrik(): void
    {
        // Admin
        $respAdminSewa = $this->actingAs($this->admin)->get(route('berkas.bukti-sewa', $this->pembayaran1->id));
        $respAdminSewa->assertStatus(200);
        $respAdminSewa->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');

        $respAdminListrik = $this->actingAs($this->admin)->get(route('berkas.bukti-listrik', $this->tagihan1->id));
        $respAdminListrik->assertStatus(200);

        // Pemilik
        $respPemilikSewa = $this->actingAs($this->pemilik)->get(route('berkas.bukti-sewa', $this->pembayaran1->id));
        $respPemilikSewa->assertStatus(200);

        $respPemilikListrik = $this->actingAs($this->pemilik)->get(route('berkas.bukti-listrik', $this->tagihan1->id));
        $respPemilikListrik->assertStatus(200);
    }

    public function test_penghuni_pemilik_sewa_dapat_mengakses_berkas_miliknya(): void
    {
        $responseSewa = $this->actingAs($this->penghuniUser1)->get(route('berkas.bukti-sewa', $this->pembayaran1->id));
        $responseSewa->assertStatus(200);

        $responseListrik = $this->actingAs($this->penghuniUser1)->get(route('berkas.bukti-listrik', $this->tagihan1->id));
        $responseListrik->assertStatus(200);
    }

    public function test_penghuni_lain_ditolak_403_saat_mengakses_bukti_sewa_milik_orang_lain(): void
    {
        // Penghuni 2 mencoba membuka berkas sewa milik Penghuni 1
        $response = $this->actingAs($this->penghuniUser2)->get(route('berkas.bukti-sewa', $this->pembayaran1->id));
        $response->assertStatus(403);
    }

    public function test_penghuni_lain_ditolak_403_saat_mengakses_bukti_listrik_milik_orang_lain(): void
    {
        // Penghuni 2 mencoba membuka berkas tagihan listrik milik Penghuni 1
        $response = $this->actingAs($this->penghuniUser2)->get(route('berkas.bukti-listrik', $this->tagihan1->id));
        $response->assertStatus(403);
    }

    public function test_akses_berkas_mengembalikan_404_jika_berkas_fisik_tidak_ada(): void
    {
        $pembayaranHilang = PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-02-01',
            'periode_mulai'     => '2026-02-01',
            'periode_selesai'   => '2026-02-28',
            'nominal'           => 800000,
            'bukti_transfer'    => 'bukti-transfer/file_tidak_ada.jpg',
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->get(route('berkas.bukti-sewa', $pembayaranHilang->id));
        $response->assertStatus(404);
    }

    public function test_berkas_lama_pada_disk_public_otomatis_dipindahkan_ke_disk_privat_dan_dihapus_dari_public(): void
    {
        // Simpan file simulasi lama di disk public
        $fileLegacy = UploadedFile::fake()->image('bukti_legacy.jpg');
        $pathLegacy = $fileLegacy->store('bukti-transfer', 'public');

        Storage::disk('public')->assertExists($pathLegacy);
        Storage::disk('local')->assertMissing($pathLegacy);

        $pembayaranLegacy = PembayaranSewa::create([
            'sewa_id'           => $this->sewa1->id,
            'tanggal_bayar'     => '2026-03-01',
            'periode_mulai'     => '2026-03-01',
            'periode_selesai'   => '2026-03-31',
            'nominal'           => 800000,
            'bukti_transfer'    => $pathLegacy,
            'status_verifikasi' => 'menunggu',
        ]);

        // Saat diakses oleh Admin
        $response = $this->actingAs($this->admin)->get(route('berkas.bukti-sewa', $pembayaranLegacy->id));
        $response->assertStatus(200);

        // Berkas otomatis telah dipindahkan ke disk privat 'local' dan dihapus dari 'public'
        Storage::disk('local')->assertExists($pathLegacy);
        Storage::disk('public')->assertMissing($pathLegacy);
    }

    public function test_user_role_penghuni_tanpa_profil_penghuni_ditolak_403_saat_akses_berkas(): void
    {
        $penghuniTanpaProfil = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->actingAs($penghuniTanpaProfil)
            ->get(route('berkas.bukti-sewa', $this->pembayaran1->id))
            ->assertStatus(403);

        $this->actingAs($penghuniTanpaProfil)
            ->get(route('berkas.bukti-listrik', $this->tagihan1->id))
            ->assertStatus(403);
    }

    public function test_berkas_operasional_tidak_tersimpan_di_disk_public(): void
    {
        // Bukti transfer pembayaran 1 dan tagihan 1 tersimpan di disk local (privat)
        Storage::disk('local')->assertExists($this->pembayaran1->bukti_transfer);
        Storage::disk('local')->assertExists($this->tagihan1->bukti_transfer);

        // Pastikan tidak ada di disk public
        Storage::disk('public')->assertMissing($this->pembayaran1->bukti_transfer);
        Storage::disk('public')->assertMissing($this->tagihan1->bukti_transfer);
    }
}
