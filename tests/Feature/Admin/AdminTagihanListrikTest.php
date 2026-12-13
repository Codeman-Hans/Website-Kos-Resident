<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTagihanListrikTest extends TestCase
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

        $kamar = Kamar::factory()->create(['nomor_kamar' => 'K-202']);
        $penghuni = Penghuni::create([
            'user_id'      => $this->penghuniUser->id,
            'nama_lengkap' => 'Siti Aminah',
            'nik'          => '3201018888880002',
            'no_hp'        => '081234567891',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Siti Aminah',
            'no_hp'             => '081234567891',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewa = Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);
    }

    public function test_admin_dapat_melihat_daftar_tagihan_listrik(): void
    {
        TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 125000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $response = $this->actingAs($this->admin)->get(route('tagihan_listrik.index'));

        $response->assertStatus(200);
        $response->assertSee('K-202');
        $response->assertSee('Siti Aminah');
        $response->assertSee('125.000');
    }

    public function test_admin_dapat_membuat_tagihan_listrik_baru(): void
    {
        $payload = [
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 2,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'status_tagihan'  => 'belum_bayar',
            'catatan_admin'   => 'Pemakaian AC 1 PK',
        ];

        $response = $this->actingAs($this->admin)->post(route('tagihan_listrik.store'), $payload);

        $response->assertRedirect(route('tagihan_listrik.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tagihan_listrik', [
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 2,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'status_tagihan'  => 'belum_bayar',
        ]);
    }

    public function test_pembuatan_tagihan_listrik_gagal_jika_kombinasi_sewa_bulan_tahun_duplikat(): void
    {
        TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 3,
            'tahun'           => 2026,
            'nominal_tagihan' => 130000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $payload = [
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 3, // duplikat
            'tahun'           => 2026, // duplikat
            'nominal_tagihan' => 140000,
            'status_tagihan'  => 'belum_bayar',
        ];

        $response = $this->actingAs($this->admin)->post(route('tagihan_listrik.store'), $payload);

        $response->assertSessionHasErrors('bulan');
    }

    public function test_admin_dapat_memverifikasi_tagihan_listrik_menjadi_lunas(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 4,
            'tahun'           => 2026,
            'nominal_tagihan' => 120000,
            'tanggal_bayar'   => '2026-04-05',
            'status_tagihan'  => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($this->admin)->post(route('tagihan_listrik.verifikasi', $tagihan->id), [
            'status_tagihan' => 'lunas',
            'catatan_admin'  => 'Pembayaran lunas terverifikasi',
        ]);

        $response->assertSessionHas('success');

        $tagihan->refresh();
        $this->assertSame('lunas', $tagihan->status_tagihan);
        $this->assertSame($this->admin->id, $tagihan->verified_by);
        $this->assertNotNull($tagihan->verified_at);
        $this->assertSame('Pembayaran lunas terverifikasi', $tagihan->catatan_admin);
    }

    public function test_admin_verifikasi_lunas_dengan_tanggal_bayar_null_otomatis_mengisi_tanggal_bayar_hari_ini(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 4,
            'tahun'           => 2026,
            'nominal_tagihan' => 120000,
            'tanggal_bayar'   => null,
            'status_tagihan'  => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($this->admin)->post(route('tagihan_listrik.verifikasi', $tagihan->id), [
            'status_tagihan' => 'lunas',
        ]);

        $response->assertSessionHas('success');
        $tagihan->refresh();
        $this->assertSame('lunas', $tagihan->status_tagihan);
        $this->assertSame(now()->toDateString(), $tagihan->tanggal_bayar);
    }

    public function test_admin_store_status_lunas_tanpa_tanggal_bayar_otomatis_mengisi_tanggal_bayar_hari_ini(): void
    {
        $payload = [
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 11,
            'tahun'           => 2026,
            'nominal_tagihan' => 175000,
            'status_tagihan'  => 'lunas',
            'tanggal_bayar'   => null,
        ];

        $response = $this->actingAs($this->admin)->post(route('tagihan_listrik.store'), $payload);
        $response->assertRedirect(route('tagihan_listrik.index'));

        $this->assertDatabaseHas('tagihan_listrik', [
            'sewa_id'        => $this->sewa->id,
            'bulan'          => 11,
            'tahun'          => 2026,
            'status_tagihan' => 'lunas',
            'tanggal_bayar'  => now()->toDateString(),
        ]);
    }

    public function test_admin_dapat_menolak_pembayaran_tagihan_listrik_dengan_catatan(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 5,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'tanggal_bayar'   => '2026-05-02',
            'status_tagihan'  => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($this->admin)->post(route('tagihan_listrik.verifikasi', $tagihan->id), [
            'status_tagihan' => 'ditolak',
            'catatan_admin'  => 'Struk transfer terpotong, silakan unggah ulang',
        ]);

        $response->assertSessionHas('success');

        $tagihan->refresh();
        $this->assertSame('ditolak', $tagihan->status_tagihan);
        $this->assertSame($this->admin->id, $tagihan->verified_by);
        $this->assertSame('Struk transfer terpotong, silakan unggah ulang', $tagihan->catatan_admin);
    }

    public function test_admin_dapat_mengedit_tagihan_listrik(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 6,
            'tahun'           => 2026,
            'nominal_tagihan' => 100000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $response = $this->actingAs($this->admin)->put(route('tagihan_listrik.update', $tagihan->id), [
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 6,
            'tahun'           => 2026,
            'nominal_tagihan' => 110000,
            'status_tagihan'  => 'belum_bayar',
            'catatan_admin'   => 'Koreksi KWh meteran',
        ]);

        $response->assertRedirect(route('tagihan_listrik.index'));
        $tagihan->refresh();
        $this->assertEquals(110000, $tagihan->nominal_tagihan);
    }

    public function test_admin_dapat_menghapus_tagihan_listrik_dan_membersihkan_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $file = UploadedFile::fake()->image('bukti_listrik.png');
        $path = $file->store('bukti-transfer', 'local');

        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa->id,
            'bulan'           => 7,
            'tahun'           => 2026,
            'nominal_tagihan' => 115000,
            'bukti_transfer'  => $path,
            'status_tagihan'  => 'menunggu_verifikasi',
        ]);

        Storage::disk('local')->assertExists($path);

        $response = $this->actingAs($this->admin)->delete(route('tagihan_listrik.destroy', $tagihan->id));

        $response->assertRedirect(route('tagihan_listrik.index'));
        $this->assertDatabaseMissing('tagihan_listrik', ['id' => $tagihan->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_non_admin_ditolak_403_saat_mengakses_modul_tagihan_listrik(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('tagihan_listrik.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($this->penghuniUser)->post(route('tagihan_listrik.store'), []);
        $responsePost->assertStatus(403);
    }
}
