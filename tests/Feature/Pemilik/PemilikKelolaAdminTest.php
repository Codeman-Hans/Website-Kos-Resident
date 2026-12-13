<?php

namespace Tests\Feature\Pemilik;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PemilikKelolaAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->admin = User::factory()->create([
            'nama'                  => 'Admin Pertama',
            'email'                 => 'admin1@example.com',
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
    }

    public function test_pemilik_dapat_melihat_daftar_admin(): void
    {
        $response = $this->actingAs($this->pemilik)->get(route('pemilik.admin.index'));

        $response->assertOk();
        $response->assertSee('Kelola Akun Admin Kos');
        $response->assertSee('Admin Pertama');
        $response->assertSee('admin1@example.com');
    }

    public function test_pemilik_dapat_membuat_akun_admin_baru(): void
    {
        $response = $this->actingAs($this->pemilik)->post(route('pemilik.admin.store'), [
            'nama'      => 'Admin Baru',
            'email'     => 'adminbaru@example.com',
            'password'  => 'password123',
            'is_active' => '1',
            // Coba suntik role pemilik, harus diabaikan dan tetap admin
            'role'      => 'pemilik',
        ]);

        $response->assertRedirect(route('pemilik.admin.index'));
        $response->assertSessionHas('success');

        $userBaru = User::where('email', 'adminbaru@example.com')->first();
        $this->assertNotNull($userBaru);
        $this->assertEquals('Admin Baru', $userBaru->nama);
        $this->assertEquals('admin', $userBaru->role); // Mutlak admin
        $this->assertTrue($userBaru->is_active);
        $this->assertTrue($userBaru->force_change_password); // Wajib ganti password pertama kali
        $this->assertTrue(Hash::check('password123', $userBaru->password));
    }

    public function test_validasi_pembuatan_admin_menolak_email_duplikat(): void
    {
        $response = $this->actingAs($this->pemilik)->post(route('pemilik.admin.store'), [
            'nama'     => 'Admin Kembar',
            'email'    => 'admin1@example.com', // Sudah terdaftar
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_pemilik_dapat_mengubah_data_admin(): void
    {
        $response = $this->actingAs($this->pemilik)->put(route('pemilik.admin.update', $this->admin->id), [
            'nama'      => 'Admin Pertama Update',
            'email'     => 'admin1_baru@example.com',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('pemilik.admin.index'));
        $this->assertDatabaseHas('users', [
            'id'    => $this->admin->id,
            'nama'  => 'Admin Pertama Update',
            'email' => 'admin1_baru@example.com',
            'role'  => 'admin',
        ]);
    }

    public function test_pemilik_dapat_mengaktifkan_dan_menonaktifkan_akun_admin(): void
    {
        $this->assertTrue($this->admin->is_active);

        // 1. Nonaktifkan admin
        $response = $this->actingAs($this->pemilik)->patch(route('pemilik.admin.toggle-active', $this->admin->id));

        $response->assertRedirect();
        $this->admin->refresh();
        $this->assertFalse($this->admin->is_active);

        // 2. Aktifkan kembali admin
        $response2 = $this->actingAs($this->pemilik)->patch(route('pemilik.admin.toggle-active', $this->admin->id));

        $response2->assertRedirect();
        $this->admin->refresh();
        $this->assertTrue($this->admin->is_active);
    }

    public function test_admin_yang_dinonaktifkan_diblokir_oleh_middleware(): void
    {
        // Nonaktifkan admin
        $this->admin->update(['is_active' => false]);

        // Coba akses halaman admin kamar
        $response = $this->actingAs($this->admin)->get(route('kamar.index'));

        // Harus di-logout dan diarahkan ke login dengan pesan error akun nonaktif
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_pemilik_tidak_bisa_menonaktifkan_akunnya_sendiri(): void
    {
        $response = $this->actingAs($this->pemilik)->patch(route('pemilik.admin.toggle-active', $this->pemilik->id));

        // Karena pemilik bukan role admin, endpoint abort 404
        $response->assertNotFound();
        $this->pemilik->refresh();
        $this->assertTrue($this->pemilik->is_active);
    }

    public function test_pemilik_tidak_bisa_mengedit_user_bukan_admin_lewat_kelola_admin(): void
    {
        $penghuniUser = User::factory()->create(['role' => 'penghuni']);

        $response = $this->actingAs($this->pemilik)->get(route('pemilik.admin.edit', $penghuniUser->id));
        $response->assertNotFound();

        $responseUpdate = $this->actingAs($this->pemilik)->put(route('pemilik.admin.update', $penghuniUser->id), [
            'nama'  => 'Hacker',
            'email' => 'hacker@example.com',
        ]);
        $responseUpdate->assertNotFound();
    }
}
