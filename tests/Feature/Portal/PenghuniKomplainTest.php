<?php

namespace Tests\Feature\Portal;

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

class PenghuniKomplainTest extends TestCase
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

        $kamar = Kamar::factory()->create(['nomor_kamar' => 'K-202']);
        $penghuni = Penghuni::create([
            'user_id'      => $this->penghuniUser->id,
            'nama_lengkap' => 'Siti Nurhaliza',
            'nik'          => '3201018888880002',
            'no_hp'        => '081234567891',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Siti Nurhaliza',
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

    public function test_penghuni_dapat_melihat_form_lapor_komplain(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('portal.komplain.create'));

        $response->assertOk();
        $response->assertSee('Lapor Kerusakan / Komplain Fasilitas');
        $response->assertSee('K-202');
    }

    public function test_penghuni_dapat_mengirim_komplain_tanpa_foto(): void
    {
        $response = $this->actingAs($this->penghuniUser)->post(route('portal.komplain.store'), [
            'deskripsi_masalah' => 'Stop kontak di dekat meja belajar tidak berfungsi.',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('komplain_fasilitas', [
            'sewa_id'           => $this->sewa->id,
            'deskripsi_masalah' => 'Stop kontak di dekat meja belajar tidak berfungsi.',
            'foto_bukti'        => null,
            'status_penanganan' => 'dilaporkan',
        ]);
    }

    public function test_penghuni_dapat_mengirim_komplain_dengan_foto(): void
    {
        $file = UploadedFile::fake()->image('kerusakan.jpg', 600, 600)->size(1024); // 1 MB

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.komplain.store'), [
            'deskripsi_masalah' => 'Pipa wastafel retak dan meneteskan air.',
            'foto_bukti'        => $file,
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $komplain = KomplainFasilitas::where('sewa_id', $this->sewa->id)->first();
        $this->assertNotNull($komplain);
        $this->assertNotNull($komplain->foto_bukti);
        $this->assertStringStartsWith('foto-komplain/', $komplain->foto_bukti);

        Storage::disk('local')->assertExists($komplain->foto_bukti);
    }

    public function test_validasi_foto_menolak_file_lebih_dari_2mb(): void
    {
        $file = UploadedFile::fake()->image('besar.jpg')->size(3000); // 3 MB

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.komplain.store'), [
            'deskripsi_masalah' => 'Kamar mandi banjir.',
            'foto_bukti'        => $file,
        ]);

        $response->assertSessionHasErrors('foto_bukti');
        $this->assertDatabaseMissing('komplain_fasilitas', [
            'deskripsi_masalah' => 'Kamar mandi banjir.',
        ]);
    }

    public function test_validasi_foto_menolak_format_selain_gambar(): void
    {
        $file = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.komplain.store'), [
            'deskripsi_masalah' => 'Kaca jendela retak.',
            'foto_bukti'        => $file,
        ]);

        $response->assertSessionHasErrors('foto_bukti');
        $this->assertDatabaseMissing('komplain_fasilitas', [
            'deskripsi_masalah' => 'Kaca jendela retak.',
        ]);
    }

    public function test_server_mengabaikan_manipulasi_sewa_id_dan_status_dari_input(): void
    {
        $otherKamar = Kamar::factory()->create(['nomor_kamar' => 'K-999']);
        $otherPengajuan = Pengajuan::create([
            'kamar_id'          => $otherKamar->id,
            'nama_calon'        => 'Orang Lain',
            'no_hp'             => '081234567800',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $otherPenghuni = Penghuni::create([
            'user_id'      => User::factory()->create(['role' => 'penghuni'])->id,
            'nama_lengkap' => 'Orang Lain',
            'nik'          => '3201010000000009',
            'no_hp'        => '081234567800',
        ]);
        $otherSewa = Sewa::create([
            'pengajuan_id'    => $otherPengajuan->id,
            'kamar_id'        => $otherKamar->id,
            'penghuni_id'     => $otherPenghuni->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 800000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        $response = $this->actingAs($this->penghuniUser)->post(route('portal.komplain.store'), [
            'sewa_id'           => $otherSewa->id,
            'status_penanganan' => 'selesai',
            'tanggal_lapor'     => '2020-01-01',
            'deskripsi_masalah' => 'Mencoba manipulasi sewa dan status.',
        ]);

        $response->assertRedirect(route('dashboard'));

        // Harus masuk ke sewa milik penghuni login, status 'dilaporkan', bukan 'selesai' dan bukan sewa orang lain
        $this->assertDatabaseHas('komplain_fasilitas', [
            'sewa_id'           => $this->sewa->id,
            'deskripsi_masalah' => 'Mencoba manipulasi sewa dan status.',
            'status_penanganan' => 'dilaporkan',
        ]);
        $this->assertDatabaseMissing('komplain_fasilitas', [
            'sewa_id'           => $otherSewa->id,
        ]);
    }

    public function test_penghuni_tanpa_sewa_aktif_ditolak_403(): void
    {
        $userTanpaSewa = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $responseCreate = $this->actingAs($userTanpaSewa)->get(route('portal.komplain.create'));
        $responseCreate->assertForbidden();

        $responseStore = $this->actingAs($userTanpaSewa)->post(route('portal.komplain.store'), [
            'deskripsi_masalah' => 'Komplain tanpa sewa.',
        ]);
        $responseStore->assertForbidden();
    }
}
