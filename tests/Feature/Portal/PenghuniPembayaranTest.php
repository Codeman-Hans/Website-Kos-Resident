<?php

namespace Tests\Feature\Portal;

use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\RekonsiliasiPembayaran;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenghuniPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $penghuniUser;
    private Sewa $sewa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->penghuniUser = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $kamar = Kamar::factory()->create(['nomor_kamar' => 'K-303']);
        $penghuni = Penghuni::create([
            'user_id'      => $this->penghuniUser->id,
            'nama_lengkap' => 'Ahmad Dahlan',
            'nik'          => '3201017777770003',
            'no_hp'        => '081234567892',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Ahmad Dahlan',
            'no_hp'             => '081234567892',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewa = Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 800000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);
    }

    public function test_penghuni_dapat_melihat_riwayat_pembayaran_di_dashboard(): void
    {
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-01-02',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 800000,
            'status_verifikasi' => 'diterima',
        ]);

        $response = $this->actingAs($this->penghuniUser)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('K-303');
        $response->assertSee('800.000');
        $response->assertSee('Diterima');
    }

    public function test_penghuni_dengan_sewa_aktif_dapat_mengunggah_bukti_bayar_sewa(): void
    {
        $file = UploadedFile::fake()->image('transfer_januari.jpg', 600, 600);

        $payload = [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-02-01',
            'periode_selesai' => '2026-02-28',
            'nominal'         => 800000,
            'bukti_transfer'  => $file,
        ];

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $pembayaran = PembayaranSewa::where('sewa_id', $this->sewa->id)
            ->where('periode_mulai', '2026-02-01')
            ->first();

        $this->assertNotNull($pembayaran);
        $this->assertSame('menunggu', $pembayaran->status_verifikasi);
        $this->assertNull($pembayaran->verified_by);
        $this->assertNull($pembayaran->verified_at);
        Storage::disk('local')->assertExists($pembayaran->bukti_transfer);
    }

    public function test_upload_bukti_bayar_sewa_gagal_jika_format_bukan_gambar_atau_pdf(): void
    {
        $file = UploadedFile::fake()->create('dokumen.txt', 50, 'text/plain');

        $payload = [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-03-01',
            'periode_selesai' => '2026-03-31',
            'nominal'         => 800000,
            'bukti_transfer'  => $file,
        ];

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);

        $response->assertSessionHasErrors('bukti_transfer');
    }

    public function test_upload_bukti_bayar_sewa_gagal_jika_ukuran_melebihi_2mb(): void
    {
        $file = UploadedFile::fake()->create('bukti_besar.pdf', 3000, 'application/pdf'); // 3 MB

        $payload = [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-04-01',
            'periode_selesai' => '2026-04-30',
            'nominal'         => 800000,
            'bukti_transfer'  => $file,
        ];

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);

        $response->assertSessionHasErrors('bukti_transfer');
    }

    public function test_penghuni_tidak_bisa_memanipulasi_status_verifikasi_dari_request(): void
    {
        $file = UploadedFile::fake()->image('bukti_hacker.jpg');

        $payload = [
            'tanggal_bayar'     => now()->toDateString(),
            'periode_mulai'     => '2026-05-01',
            'periode_selesai'   => '2026-05-31',
            'nominal'           => 800000,
            'bukti_transfer'    => $file,
            'status_verifikasi' => 'diterima', // manipulasi input
            'verified_by'       => 1,          // manipulasi input
        ];

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);

        $pembayaran = PembayaranSewa::where('sewa_id', $this->sewa->id)
            ->where('periode_mulai', '2026-05-01')
            ->first();

        $this->assertNotNull($pembayaran);
        $this->assertSame('menunggu', $pembayaran->status_verifikasi);
        $this->assertNull($pembayaran->verified_by);
    }

    public function test_penghuni_dapat_mengunggah_ulang_bukti_bayar_sewa_yang_ditolak_dan_menghapus_file_lama(): void
    {
        $fileLama = UploadedFile::fake()->image('bukti_buram.jpg');
        $pathLama = $fileLama->store('bukti-transfer', 'local');

        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-06-01',
            'periode_mulai'     => '2026-06-01',
            'periode_selesai'   => '2026-06-30',
            'nominal'           => 800000,
            'bukti_transfer'    => $pathLama,
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Foto tidak jelas / blur',
            'verified_by'       => 1,
            'verified_at'       => now(),
        ]);

        Storage::disk('local')->assertExists($pathLama);

        // Penghuni mengunggah bukti baru untuk periode yang sama
        $fileBaru = UploadedFile::fake()->image('bukti_jelas.png');

        $payload = [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-06-01',
            'periode_selesai' => '2026-06-30',
            'nominal'         => 800000,
            'bukti_transfer'  => $fileBaru,
        ];

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $pembayaran->refresh();
        $this->assertSame('menunggu', $pembayaran->status_verifikasi);
        $this->assertSame('[Riwayat Penolakan: Foto tidak jelas / blur]', $pembayaran->catatan_admin);
        $this->assertNull($pembayaran->verified_by);
        $this->assertNotSame($pathLama, $pembayaran->bukti_transfer);

        // File baru tersimpan di disk local, file lama telah dihapus
        Storage::disk('local')->assertExists($pembayaran->bukti_transfer);
        Storage::disk('local')->assertMissing($pathLama);
    }

    public function test_penghuni_ditolak_jika_mencoba_mengajukan_periode_yang_sudah_menunggu_atau_diterima(): void
    {
        PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-07-01',
            'periode_mulai'     => '2026-07-01',
            'periode_selesai'   => '2026-07-31',
            'nominal'           => 800000,
            'status_verifikasi' => 'menunggu',
        ]);

        $file = UploadedFile::fake()->image('bukti_kedua.jpg');

        $payload = [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-07-01', // duplikat periode menunggu
            'periode_selesai' => '2026-07-31',
            'nominal'         => 800000,
            'bukti_transfer'  => $file,
        ];

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);

        $response->assertSessionHasErrors('periode_mulai');
    }

    public function test_user_tanpa_sewa_aktif_ditolak_403_saat_mengakses_form_pembayaran(): void
    {
        $userTanpaSewa = User::factory()->create([
            'role'      => 'penghuni',
            'is_active' => true,
        ]);

        $response = $this->actingAs($userTanpaSewa)->get(route('portal.pembayaran.create'));
        $response->assertStatus(403);
    }

    public function test_file_bukti_sewa_dibersihkan_jika_transaksi_database_gagal(): void
    {
        $file = UploadedFile::fake()->image('bukti_fail.jpg');

        $payload = [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-08-01',
            'periode_selesai' => '2026-08-31',
            'nominal'         => 800000,
            'bukti_transfer'  => $file,
        ];

        // Simulasi error database pada event creating PembayaranSewa
        PembayaranSewa::creating(function () {
            throw new \RuntimeException('Database error simulated');
        });

        try {
            $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), $payload);
        } catch (\RuntimeException $e) {
            // Expected simulation
        }

        // Pastikan tidak ada file yang tertinggal di direktori bukti-transfer
        $files = Storage::disk('local')->files('bukti-transfer');
        $this->assertEmpty($files, 'File baru harus dibersihkan jika database gagal.');
    }

    public function test_nominal_kurang_atau_lebih_dan_periode_tidak_cocok_ditolak(): void
    {
        $file = UploadedFile::fake()->image('bukti.jpg');

        // Nominal kurang
        $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-03-01',
            'periode_selesai' => '2026-03-31',
            'nominal'         => 700000,
            'bukti_transfer'  => $file,
        ])->assertSessionHasErrors('nominal');

        // Nominal lebih
        $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-03-01',
            'periode_selesai' => '2026-03-31',
            'nominal'         => 900000,
            'bukti_transfer'  => $file,
        ])->assertSessionHasErrors('nominal');

        // Periode tidak cocok siklus anniversary
        $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-03-05',
            'periode_selesai' => '2026-04-04',
            'nominal'         => 800000,
            'bukti_transfer'  => $file,
        ])->assertSessionHasErrors('periode_mulai');
    }

    public function test_pengajuan_ulang_ditolak_jika_siklus_sudah_direkonsiliasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $ditolak = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-04-01',
            'periode_mulai'     => '2026-04-01',
            'periode_selesai'   => '2026-04-30',
            'nominal'           => 800000,
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Buram',
        ]);

        $historis = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-04-02',
            'periode_mulai'     => '2026-04-02',
            'periode_selesai'   => '2026-04-30',
            'nominal'           => 800000,
            'status_verifikasi' => 'diterima',
        ]);

        RekonsiliasiPembayaran::create([
            'sewa_id'             => $this->sewa->id,
            'pembayaran_sewa_id'  => $historis->id,
            'siklus_mulai'        => '2026-04-01',
            'siklus_selesai'      => '2026-04-30',
            'catatan_pemeriksaan' => 'Sudah direkonsiliasi.',
            'diperiksa_oleh'      => $admin->id,
            'diperiksa_at'        => now(),
        ]);

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-04-01',
            'periode_selesai' => '2026-04-30',
            'nominal'         => 800000,
            'bukti_transfer'  => UploadedFile::fake()->image('ulang.jpg'),
        ]);

        $response->assertSessionHasErrors('periode_mulai');
        $this->assertSame('ditolak', $ditolak->fresh()->status_verifikasi);
        $this->assertDatabaseHas('rekonsiliasi_pembayaran', ['pembayaran_sewa_id' => $historis->id]);
    }

    public function test_kegagalan_database_saat_pengajuan_ulang_mempertahankan_file_lama_dan_membersihkan_file_baru(): void
    {
        $pathLama = UploadedFile::fake()->image('lama.jpg')->store('bukti-transfer', 'local');

        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-05-01',
            'periode_mulai'     => '2026-05-01',
            'periode_selesai'   => '2026-05-31',
            'nominal'           => 800000,
            'bukti_transfer'    => $pathLama,
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Buram',
        ]);

        DB::statement('CREATE TRIGGER fail_update_pembayaran BEFORE UPDATE ON pembayaran_sewa BEGIN SELECT RAISE(ABORT, "Simulasi gagal DB"); END;');

        try {
            try {
                $this->withoutExceptionHandling()
                    ->actingAs($this->penghuniUser)
                    ->post(route('portal.pembayaran.store'), [
                        'tanggal_bayar'   => now()->toDateString(),
                        'periode_mulai'   => '2026-05-01',
                        'periode_selesai' => '2026-05-31',
                        'nominal'         => 800000,
                        'bukti_transfer'  => UploadedFile::fake()->image('baru_gagal.jpg'),
                    ]);
            } catch (\Throwable) {
                // Diharapkan gagal
            }
        } finally {
            DB::statement('DROP TRIGGER IF EXISTS fail_update_pembayaran');
        }

        Storage::disk('local')->assertExists($pathLama);
        $this->assertCount(1, Storage::disk('local')->files('bukti-transfer'));
        $this->assertSame($pathLama, $pembayaran->fresh()->bukti_transfer);
    }

    public function test_pengajuan_ulang_dan_penolakan_berulang_mempertahankan_seluruh_riwayat_penolakan(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'force_change_password' => false]);

        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_bayar'     => '2026-08-01',
            'periode_mulai'     => '2026-08-01',
            'periode_selesai'   => '2026-08-31',
            'nominal'           => 800000,
            'bukti_transfer'    => UploadedFile::fake()->image('v1.jpg')->store('bukti-transfer', 'local'),
            'status_verifikasi' => 'menunggu',
        ]);

        // Penolakan ke-1
        $this->actingAs($admin)->post(route('pembayaran_sewa.verifikasi', $pembayaran->id), [
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Penolakan pertama buram',
        ])->assertSessionHas('success');

        // Pengajuan ulang ke-1
        $this->actingAs($this->penghuniUser)->post(route('portal.pembayaran.store'), [
            'tanggal_bayar'   => now()->toDateString(),
            'periode_mulai'   => '2026-08-01',
            'periode_selesai' => '2026-08-31',
            'nominal'         => 800000,
            'bukti_transfer'  => UploadedFile::fake()->image('v2.jpg'),
        ])->assertRedirect(route('dashboard'));

        // Penolakan ke-2
        $this->actingAs($admin)->post(route('pembayaran_sewa.verifikasi', $pembayaran->id), [
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Penolakan kedua nominal terpotong',
        ])->assertSessionHas('success');

        $catatan = $pembayaran->fresh()->catatan_admin;
        $this->assertStringContainsString('[Riwayat Penolakan: Penolakan pertama buram]', $catatan);
        $this->assertStringContainsString('Catatan Terbaru: Penolakan kedua nominal terpotong', $catatan);
    }
}
