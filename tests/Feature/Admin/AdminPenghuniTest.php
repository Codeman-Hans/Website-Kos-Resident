<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPenghuniTest extends TestCase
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

    public function test_admin_dapat_melihat_dan_membuat_data_penghuni(): void
    {
        $targetUser = User::factory()->create(['role' => 'penghuni']);

        $payload = [
            'user_id'        => $targetUser->id,
            'nama_lengkap'   => 'Rian Firmansyah',
            'nik'            => '3201012345670001',
            'no_hp'          => '081234567890',
            'alamat_asal'    => 'Jl. Pahlawan No. 45, Semarang',
            'kontak_darurat' => '081299998888 (Ayah)',
        ];

        $response = $this->actingAs($this->admin)->post(route('penghuni.store'), $payload);

        $response->assertRedirect(route('penghuni.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('penghuni', [
            'nama_lengkap' => 'Rian Firmansyah',
            'nik'          => '3201012345670001',
            'user_id'      => $targetUser->id,
        ]);
    }

    public function test_pembuatan_penghuni_gagal_jika_nik_duplikat(): void
    {
        $existingUser = User::factory()->create(['role' => 'penghuni']);
        Penghuni::create([
            'user_id'      => $existingUser->id,
            'nama_lengkap' => 'Penghuni 1',
            'nik'          => '3201012345670001',
            'no_hp'        => '081234567890',
        ]);

        $newUser = User::factory()->create(['role' => 'penghuni']);
        $payload = [
            'user_id'      => $newUser->id,
            'nama_lengkap' => 'Penghuni 2 Duplikat NIK',
            'nik'          => '3201012345670001', // duplikat
            'no_hp'        => '081299998888',
        ];

        $response = $this->actingAs($this->admin)->post(route('penghuni.store'), $payload);

        $response->assertSessionHasErrors('nik');
    }

    public function test_admin_dapat_mengupdate_biodata_penghuni(): void
    {
        $penghuniUser = User::factory()->create(['role' => 'penghuni']);
        $penghuni = Penghuni::create([
            'user_id'      => $penghuniUser->id,
            'nama_lengkap' => 'Nama Lama',
            'nik'          => 'BELUM-ISI-1',
            'no_hp'        => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->put(route('penghuni.update', $penghuni->id), [
            'user_id'        => $penghuniUser->id,
            'nama_lengkap'   => 'Nama Lengkap Baru',
            'nik'            => '3201019999990001', // NIK resmi
            'no_hp'          => '081234567890',
            'alamat_asal'    => 'Bandung',
            'kontak_darurat' => '081111222333',
        ]);

        $response->assertRedirect(route('penghuni.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('penghuni', [
            'id'           => $penghuni->id,
            'nama_lengkap' => 'Nama Lengkap Baru',
            'nik'          => '3201019999990001',
        ]);
    }

    public function test_penghuni_dengan_riwayat_sewa_ditolak_saat_dihapus(): void
    {
        $kamar = Kamar::factory()->create();
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = Penghuni::create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Penghuni Terikat Sewa',
            'nik'          => '3201015555550001',
            'no_hp'        => '081234567890',
        ]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Penghuni Terikat Sewa',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);

        Sewa::create([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->toDateString(),
            'harga_sewa'      => 800000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('penghuni.destroy', $penghuni->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('penghuni', ['id' => $penghuni->id]);
    }

    public function test_penghuni_tanpa_riwayat_sewa_dapat_dihapus_tanpa_menghapus_akun_user(): void
    {
        $targetUser = User::factory()->create(['role' => 'penghuni']);

        $penghuni = Penghuni::create([
            'user_id'      => $targetUser->id,
            'nama_lengkap' => 'Penghuni Bebas',
            'nik'          => '3201017777770001',
            'no_hp'        => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('penghuni.destroy', $penghuni->id));

        $response->assertRedirect(route('penghuni.index'));
        $response->assertSessionHas('success');

        // Data penghuni terhapus
        $this->assertDatabaseMissing('penghuni', ['id' => $penghuni->id]);

        // Akun user tidak terhapus otomatis
        $this->assertDatabaseHas('users', ['id' => $targetUser->id]);
    }

    public function test_non_admin_ditolak_403_saat_mengakses_modul_penghuni(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('penghuni.index'));
        $response->assertStatus(403);
    }
}
