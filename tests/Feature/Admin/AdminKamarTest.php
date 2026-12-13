<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminKamarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuniUser;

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
    }

    public function test_admin_dapat_melihat_daftar_kamar(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'A101']);

        $response = $this->actingAs($this->admin)->get(route('kamar.index'));

        $response->assertStatus(200);
        $response->assertSee('A101');
    }

    public function test_admin_berhasil_menambah_kamar_valid(): void
    {
        $payload = [
            'nomor_kamar'     => 'B201',
            'tipe_kamar'      => 'VIP AC',
            'fasilitas'       => 'AC, Kamar mandi dalam, Kasur springbed',
            'harga_per_bulan' => 1500000,
            'status_kamar'    => 'tersedia',
        ];

        $response = $this->actingAs($this->admin)->post(route('kamar.store'), $payload);

        $response->assertRedirect(route('kamar.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kamar', [
            'nomor_kamar'  => 'B201',
            'tipe_kamar'   => 'VIP AC',
            'status_kamar' => 'tersedia',
        ]);
    }

    public function test_tambah_kamar_gagal_jika_nomor_kamar_duplikat(): void
    {
        Kamar::factory()->create(['nomor_kamar' => 'A101']);

        $payload = [
            'nomor_kamar'     => 'A101', // duplikat
            'tipe_kamar'      => 'Standar',
            'harga_per_bulan' => 800000,
            'status_kamar'    => 'tersedia',
        ];

        $response = $this->actingAs($this->admin)->post(route('kamar.store'), $payload);

        $response->assertSessionHasErrors('nomor_kamar');
    }

    public function test_admin_berhasil_memperbarui_kamar(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'A101',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'A101-Renov',
            'tipe_kamar'      => 'Deluxe',
            'fasilitas'       => 'Fasilitas baru',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'maintenance',
        ]);

        $response->assertRedirect(route('kamar.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kamar', [
            'id'           => $kamar->id,
            'nomor_kamar'  => 'A101-Renov',
            'status_kamar' => 'maintenance',
        ]);
    }

    public function test_kamar_tanpa_riwayat_berhasil_dihapus(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'HapusMe']);

        $response = $this->actingAs($this->admin)->delete(route('kamar.destroy', $kamar->id));

        $response->assertRedirect(route('kamar.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('kamar', ['id' => $kamar->id]);
    }

    public function test_kamar_dengan_riwayat_sewa_atau_pengajuan_ditolak_saat_dihapus(): void
    {
        $kamar = Kamar::factory()->create();

        // Buat riwayat pengajuan pada kamar tersebut
        Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Pelindung',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('kamar.destroy', $kamar->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id]);
    }

    public function test_non_admin_ditolak_403_saat_mengakses_modul_kamar(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('kamar.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($this->penghuniUser)->post(route('kamar.store'), [
            'nomor_kamar'     => 'X99',
            'tipe_kamar'      => 'Standar',
            'harga_per_bulan' => 500000,
            'status_kamar'    => 'tersedia',
        ]);
        $responsePost->assertStatus(403);
    }

    public function test_guest_diredirect_ke_login_saat_mengakses_modul_kamar(): void
    {
        $response = $this->get(route('kamar.index'));
        $response->assertRedirect(route('login'));
    }
}
