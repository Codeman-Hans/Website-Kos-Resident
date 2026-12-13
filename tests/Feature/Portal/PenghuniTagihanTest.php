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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenghuniTagihanTest extends TestCase
{
    use RefreshDatabase;

    private User $penghuniUser1;
    private User $penghuniUser2;
    private Sewa $sewa1;
    private Sewa $sewa2;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        // Penghuni 1
        $this->penghuniUser1 = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $kamar1 = Kamar::factory()->create(['nomor_kamar' => 'K-401']);
        $penghuni1 = Penghuni::create([
            'user_id'      => $this->penghuniUser1->id,
            'nama_lengkap' => 'Penghuni Satu',
            'nik'          => '3201017777770004',
            'no_hp'        => '081234567894',
        ]);
        $pengajuan1 = Pengajuan::create([
            'kamar_id'          => $kamar1->id,
            'nama_calon'        => 'Penghuni Satu',
            'no_hp'             => '081234567894',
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

        // Penghuni 2
        $this->penghuniUser2 = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $kamar2 = Kamar::factory()->create(['nomor_kamar' => 'K-402']);
        $penghuni2 = Penghuni::create([
            'user_id'      => $this->penghuniUser2->id,
            'nama_lengkap' => 'Penghuni Dua',
            'nik'          => '3201017777770005',
            'no_hp'        => '081234567895',
        ]);
        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar2->id,
            'nama_calon'        => 'Penghuni Dua',
            'no_hp'             => '081234567895',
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

    public function test_penghuni_dapat_melihat_tagihan_listrik_miliknya_di_dashboard(): void
    {
        TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 120000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $response = $this->actingAs($this->penghuniUser1)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('120.000');
        $response->assertSee('Januari 2026');
        $response->assertSee('Belum Bayar');
    }

    public function test_penghuni_dapat_mengunggah_bukti_transfer_tagihan_listrik_miliknya(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 2,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $file = UploadedFile::fake()->image('bukti_listrik.jpg');

        $response = $this->actingAs($this->penghuniUser1)->post(route('portal.tagihan.bayar', $tagihan->id), [
            'bukti_transfer' => $file,
        ]);

        $response->assertSessionHas('success');

        $tagihan->refresh();
        $this->assertSame('menunggu_verifikasi', $tagihan->status_tagihan);
        $this->assertNotNull($tagihan->tanggal_bayar);
        Storage::disk('local')->assertExists($tagihan->bukti_transfer);
    }

    public function test_penghuni_ditolak_403_jika_mencoba_membayar_tagihan_milik_penghuni_lain(): void
    {
        // Tagihan milik sewa 2
        $tagihanMilikOrangLain = TagihanListrik::create([
            'sewa_id'         => $this->sewa2->id,
            'bulan'           => 3,
            'tahun'           => 2026,
            'nominal_tagihan' => 135000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $file = UploadedFile::fake()->image('bukti_iseng.jpg');

        // Penghuni 1 mencoba membayar tagihan milik penghuni 2
        $response = $this->actingAs($this->penghuniUser1)->post(route('portal.tagihan.bayar', $tagihanMilikOrangLain->id), [
            'bukti_transfer' => $file,
        ]);

        $response->assertStatus(403);
    }

    public function test_penghuni_tidak_dapat_mengunggah_bukti_pada_tagihan_yang_sudah_lunas_atau_menunggu_verifikasi(): void
    {
        $tagihanLunas = TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 4,
            'tahun'           => 2026,
            'nominal_tagihan' => 110000,
            'status_tagihan'  => 'lunas',
        ]);

        $file = UploadedFile::fake()->image('bukti_iseng.jpg');

        $response = $this->actingAs($this->penghuniUser1)->post(route('portal.tagihan.bayar', $tagihanLunas->id), [
            'bukti_transfer' => $file,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_penghuni_dapat_mengunggah_ulang_bukti_tagihan_yang_ditolak_dan_file_lama_terhapus(): void
    {
        $fileLama = UploadedFile::fake()->image('bukti_lama.png');
        $pathLama = $fileLama->store('bukti-transfer', 'local');

        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 5,
            'tahun'           => 2026,
            'nominal_tagihan' => 140000,
            'bukti_transfer'  => $pathLama,
            'status_tagihan'  => 'ditolak',
            'catatan_admin'   => 'Bukti buram',
            'verified_by'     => 1,
            'verified_at'     => now(),
        ]);

        Storage::disk('local')->assertExists($pathLama);

        $fileBaru = UploadedFile::fake()->image('bukti_reupload.png');

        $response = $this->actingAs($this->penghuniUser1)->post(route('portal.tagihan.bayar', $tagihan->id), [
            'bukti_transfer' => $fileBaru,
        ]);

        $response->assertSessionHas('success');

        $tagihan->refresh();
        $this->assertSame('menunggu_verifikasi', $tagihan->status_tagihan);
        $this->assertNull($tagihan->verified_by);
        $this->assertNull($tagihan->verified_at);
        $this->assertNotSame($pathLama, $tagihan->bukti_transfer);

        Storage::disk('local')->assertExists($tagihan->bukti_transfer);
        Storage::disk('local')->assertMissing($pathLama);
    }

    public function test_upload_bukti_tagihan_gagal_jika_file_tidak_valid(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 6,
            'tahun'           => 2026,
            'nominal_tagihan' => 125000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $fileSalah = UploadedFile::fake()->create('script.sh', 50, 'text/x-shellscript');

        $response = $this->actingAs($this->penghuniUser1)->post(route('portal.tagihan.bayar', $tagihan->id), [
            'bukti_transfer' => $fileSalah,
        ]);

        $response->assertSessionHasErrors('bukti_transfer');
    }

    public function test_file_bukti_tagihan_dibersihkan_jika_transaksi_database_gagal(): void
    {
        $tagihan = TagihanListrik::create([
            'sewa_id'         => $this->sewa1->id,
            'bulan'           => 7,
            'tahun'           => 2026,
            'nominal_tagihan' => 150000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        $file = UploadedFile::fake()->image('bukti_listrik_fail.jpg');

        // Simulasi error database pada event updating TagihanListrik
        TagihanListrik::updating(function () {
            throw new \RuntimeException('Database error simulated on tagihan update');
        });

        try {
            $this->actingAs($this->penghuniUser1)->post(route('portal.tagihan.bayar', $tagihan->id), [
                'bukti_transfer' => $file,
            ]);
        } catch (\RuntimeException $e) {
            // Expected
        }

        // Pastikan tidak ada file yang tertinggal di direktori bukti-transfer
        $files = Storage::disk('local')->files('bukti-transfer');
        $this->assertEmpty($files, 'File bukti tagihan baru harus dibersihkan jika database gagal.');
    }
}
