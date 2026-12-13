<?php

namespace Tests\Feature\Security;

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

class KomplainSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pemilik;
    private User $penghuniUser1;
    private User $penghuniUser2;
    private KomplainFasilitas $komplain1;
    private string $filePath1;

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
        $sewa1 = Sewa::create([
            'pengajuan_id'    => $pengajuan1->id,
            'kamar_id'        => $kamar1->id,
            'penghuni_id'     => $penghuni1->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 900000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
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
        Sewa::create([
            'pengajuan_id'    => $pengajuan2->id,
            'kamar_id'        => $kamar2->id,
            'penghuni_id'     => $penghuni2->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 900000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        // Upload fake file in private 'local' disk
        $file1 = UploadedFile::fake()->image('bukti_rusak.jpg');
        $this->filePath1 = $file1->store('foto-komplain', 'local');

        $this->komplain1 = KomplainFasilitas::create([
            'sewa_id'           => $sewa1->id,
            'tanggal_lapor'     => '2026-01-10',
            'deskripsi_masalah' => 'Kran wastafel patah.',
            'foto_bukti'        => $this->filePath1,
            'status_penanganan' => 'dilaporkan',
        ]);
    }

    public function test_tamu_tidak_dapat_mengakses_foto_komplain(): void
    {
        $response = $this->get(route('berkas.foto-komplain', $this->komplain1->id));
        $response->assertRedirect(route('login'));
    }

    public function test_user_yang_harus_ganti_password_diblokir(): void
    {
        $userForce = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => true,
        ]);

        $response = $this->actingAs($userForce)->get(route('berkas.foto-komplain', $this->komplain1->id));
        $response->assertRedirect(route('password.change'));
    }

    public function test_admin_dapat_mengakses_foto_komplain(): void
    {
        $response = $this->actingAs($this->admin)->get(route('berkas.foto-komplain', $this->komplain1->id));
        $response->assertOk();
    }

    public function test_pemilik_dapat_mengakses_foto_komplain(): void
    {
        $response = $this->actingAs($this->pemilik)->get(route('berkas.foto-komplain', $this->komplain1->id));
        $response->assertOk();
    }

    public function test_penghuni_pemilik_kontrak_dapat_mengakses_foto_komplainnya(): void
    {
        $response = $this->actingAs($this->penghuniUser1)->get(route('berkas.foto-komplain', $this->komplain1->id));
        $response->assertOk();
    }

    public function test_penghuni_lain_dilarang_mengakses_foto_komplain_orang_lain_idor_guard(): void
    {
        $response = $this->actingAs($this->penghuniUser2)->get(route('berkas.foto-komplain', $this->komplain1->id));
        $response->assertForbidden();
    }

    public function test_mengembalikan_404_jika_komplain_tidak_memiliki_foto(): void
    {
        $komplainTanpaFoto = KomplainFasilitas::create([
            'sewa_id'           => $this->komplain1->sewa_id,
            'tanggal_lapor'     => '2026-01-11',
            'deskripsi_masalah' => 'Tanpa foto.',
            'foto_bukti'        => null,
            'status_penanganan' => 'dilaporkan',
        ]);

        $response = $this->actingAs($this->admin)->get(route('berkas.foto-komplain', $komplainTanpaFoto->id));
        $response->assertNotFound();
    }

    public function test_mengembalikan_404_jika_file_fisik_tidak_ditemukan(): void
    {
        $komplainHilang = KomplainFasilitas::create([
            'sewa_id'           => $this->komplain1->sewa_id,
            'tanggal_lapor'     => '2026-01-11',
            'deskripsi_masalah' => 'File hilang dari disk.',
            'foto_bukti'        => 'foto-komplain/tidak_ada_di_disk.jpg',
            'status_penanganan' => 'dilaporkan',
        ]);

        $response = $this->actingAs($this->admin)->get(route('berkas.foto-komplain', $komplainHilang->id));
        $response->assertNotFound();
    }

    public function test_dapat_melayani_berkas_legacy_pada_disk_public_dengan_aman(): void
    {
        $fileLegacy = UploadedFile::fake()->image('legacy.png');
        $pathLegacy = $fileLegacy->store('foto-komplain', 'public');

        $komplainLegacy = KomplainFasilitas::create([
            'sewa_id'           => $this->komplain1->sewa_id,
            'tanggal_lapor'     => '2026-01-05',
            'deskripsi_masalah' => 'Komplain legacy.',
            'foto_bukti'        => $pathLegacy,
            'status_penanganan' => 'dilaporkan',
        ]);

        // Admin can access legacy file through the protected endpoint
        $responseAdmin = $this->actingAs($this->admin)->get(route('berkas.foto-komplain', $komplainLegacy->id));
        $responseAdmin->assertOk();

        // Other tenant is still forbidden
        $responseTenant2 = $this->actingAs($this->penghuniUser2)->get(route('berkas.foto-komplain', $komplainLegacy->id));
        $responseTenant2->assertForbidden();
    }
}
