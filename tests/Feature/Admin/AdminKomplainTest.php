<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\KomplainFasilitas;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminKomplainTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniUser;
    private Sewa $sewa;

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

    public function test_admin_dapat_melihat_daftar_komplain(): void
    {
        KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Keran air bocor di kamar mandi.',
            'status_penanganan' => 'dilaporkan',
        ]);

        $response = $this->actingAs($this->admin)->get(route('komplain_fasilitas.index'));

        $response->assertOk();
        $response->assertSee('Data Komplain Fasilitas');
        $response->assertSee('Keran air bocor');
        $response->assertSee('K-101');
    }

    public function test_admin_dapat_melihat_detail_komplain(): void
    {
        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Lampu utama padam dan saklar kendor.',
            'status_penanganan' => 'dilaporkan',
        ]);

        $response = $this->actingAs($this->admin)->get(route('komplain_fasilitas.show', $komplain->id));

        $response->assertOk();
        $response->assertSee('Detail Komplain Fasilitas');
        $response->assertSee('Lampu utama padam');
        $response->assertSee('K-101');
    }

    public function test_admin_dapat_menambah_komplain(): void
    {
        $response = $this->actingAs($this->admin)->post(route('komplain_fasilitas.store'), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-12',
            'deskripsi_masalah' => 'Pintu kamar mandi rusak engselnya.',
            'status_penanganan' => 'dilaporkan',
        ]);

        $response->assertRedirect(route('komplain_fasilitas.index'));
        $this->assertDatabaseHas('komplain_fasilitas', [
            'sewa_id'           => $this->sewa->id,
            'deskripsi_masalah' => 'Pintu kamar mandi rusak engselnya.',
            'status_penanganan' => 'dilaporkan',
        ]);
    }

    public function test_admin_dapat_mengubah_komplain(): void
    {
        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Masalah lama.',
            'status_penanganan' => 'dilaporkan',
        ]);

        $response = $this->actingAs($this->admin)->put(route('komplain_fasilitas.update', $komplain->id), [
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-11',
            'deskripsi_masalah' => 'Deskripsi diperbarui oleh admin.',
            'status_penanganan' => 'diproses',
        ]);

        $response->assertRedirect(route('komplain_fasilitas.index'));
        $this->assertDatabaseHas('komplain_fasilitas', [
            'id'                => $komplain->id,
            'deskripsi_masalah' => 'Deskripsi diperbarui oleh admin.',
            'status_penanganan' => 'diproses',
        ]);
    }

    public function test_admin_dapat_memperbarui_status_secara_bertahap(): void
    {
        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'AC tidak dingin.',
            'status_penanganan' => 'dilaporkan',
        ]);

        // 1. Dilaporkan -> Diproses (Valid)
        $response1 = $this->actingAs($this->admin)->patch(route('komplain_fasilitas.status', $komplain->id), [
            'status_penanganan' => 'diproses',
        ]);

        $response1->assertRedirect();
        $this->assertDatabaseHas('komplain_fasilitas', [
            'id'                => $komplain->id,
            'status_penanganan' => 'diproses',
        ]);

        // 2. Diproses -> Selesai (Valid)
        $response2 = $this->actingAs($this->admin)->patch(route('komplain_fasilitas.status', $komplain->id), [
            'status_penanganan' => 'selesai',
        ]);

        $response2->assertRedirect();
        $this->assertDatabaseHas('komplain_fasilitas', [
            'id'                => $komplain->id,
            'status_penanganan' => 'selesai',
        ]);
    }

    public function test_transisi_status_tidak_boleh_melompati_tahapan(): void
    {
        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Wastafel macet.',
            'status_penanganan' => 'dilaporkan',
        ]);

        // Dilaporkan -> Selesai langsung (Harus ditolak oleh validasi)
        $response = $this->actingAs($this->admin)->patch(route('komplain_fasilitas.status', $komplain->id), [
            'status_penanganan' => 'selesai',
        ]);

        $response->assertSessionHasErrors('status_penanganan');
        $this->assertDatabaseHas('komplain_fasilitas', [
            'id'                => $komplain->id,
            'status_penanganan' => 'dilaporkan',
        ]);
    }

    public function test_admin_dapat_menghapus_komplain_dan_berkasnya(): void
    {
        $file = UploadedFile::fake()->image('komplain.jpg');
        $path = $file->store('foto-komplain', 'local');

        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Plafon retak.',
            'foto_bukti'        => $path,
            'status_penanganan' => 'dilaporkan',
        ]);

        Storage::disk('local')->assertExists($path);

        $response = $this->actingAs($this->admin)->delete(route('komplain_fasilitas.destroy', $komplain->id));

        $response->assertRedirect(route('komplain_fasilitas.index'));
        $this->assertDatabaseMissing('komplain_fasilitas', ['id' => $komplain->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_foto_tidak_dihapus_jika_penghapusan_database_gagal(): void
    {
        $file = UploadedFile::fake()->image('bukti_penting.jpg');
        $path = $file->store('foto-komplain', 'local');

        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Kerusakan genteng bocor.',
            'foto_bukti'        => $path,
            'status_penanganan' => 'dilaporkan',
        ]);

        Storage::disk('local')->assertExists($path);

        // Pasang event listener deleting yang melempar exception untuk mensimulasikan kegagalan transaksi database
        KomplainFasilitas::deleting(function () {
            throw new \RuntimeException('Simulasi kegagalan query database saat delete.');
        });

        try {
            $this->actingAs($this->admin)->delete(route('komplain_fasilitas.destroy', $komplain->id));
        } catch (\Throwable $e) {
            // Tangkap exception yang sengaja dilempar oleh listener
        }

        // Pastikan record database tetap ada dan file foto fisik TIDAK terhapus
        $this->assertDatabaseHas('komplain_fasilitas', ['id' => $komplain->id]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_kegagalan_penghapusan_file_fisik_dicatat_dan_tidak_menggagalkan_respon(): void
    {
        \Illuminate\Support\Facades\Log::spy();

        $file = UploadedFile::fake()->image('bukti_rusak.jpg');
        $path = $file->store('foto-komplain', 'local');

        $komplain = KomplainFasilitas::create([
            'sewa_id'           => $this->sewa->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Pagar depan patah.',
            'foto_bukti'        => $path,
            'status_penanganan' => 'dilaporkan',
        ]);

        // Simulasikan kegagalan saat Storage menghapus berkas
        Storage::shouldReceive('disk')->with('local')->andReturnSelf();
        Storage::shouldReceive('exists')->with($path)->andReturn(true);
        Storage::shouldReceive('delete')->with($path)->andThrow(new \RuntimeException('Disk I/O failure simulation'));
        Storage::shouldReceive('disk')->with('public')->andReturnSelf();
        Storage::shouldReceive('exists')->andReturn(false);

        $response = $this->actingAs($this->admin)->delete(route('komplain_fasilitas.destroy', $komplain->id));

        $response->assertRedirect(route('komplain_fasilitas.index'));
        $this->assertDatabaseMissing('komplain_fasilitas', ['id' => $komplain->id]);

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->withArgs(function ($message) use ($path) {
                return str_contains($message, $path);
            });
    }

    public function test_penghuni_tidak_dapat_mengakses_manajemen_komplain_admin(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('komplain_fasilitas.index'));
        $response->assertForbidden();
    }
}
