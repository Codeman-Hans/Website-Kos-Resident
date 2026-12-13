<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthStage2Test extends TestCase
{
    use RefreshDatabase;

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@koskos.com',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'nonaktif@koskos.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'email' => 'Akun Anda telah dinonaktifkan. Hubungi pengelola kos.',
        ]);
    }

    public function test_akun_aktif_bisa_login(): void
    {
        $user = User::factory()->create([
            'email' => 'aktif@koskos.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
            'force_change_password' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'aktif@koskos.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_akun_sedang_login_langsung_ditolak_jika_dinonaktifkan_secara_runtime(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'force_change_password' => false,
        ]);

        // Login saat aktif
        $this->actingAs($user);

        // Dinonaktifkan oleh admin/pemilik
        $user->is_active = false;
        $user->save();

        // Akses route yang dilindungi
        $response = $this->get('/dashboard');

        // Otomatis ter-logout dan redirect ke login dengan pesan error
        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Akun Anda telah dinonaktifkan. Hubungi pengelola kos.',
        ]);
    }

    public function test_force_change_password_redirects_to_password_change_route(): void
    {
        $user = User::factory()->create([
            'force_change_password' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('password.change'));
        $response->assertSessionHas('warning', 'Anda wajib mengganti password sebelum melanjutkan.');
    }

    public function test_halaman_ganti_password_bisa_diakses_saat_force_change_password_true(): void
    {
        $user = User::factory()->create([
            'force_change_password' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/ganti-password');

        $response->assertStatus(200);
        $response->assertSee('Ganti Password');
    }

    public function test_ganti_password_validasi_current_password_harus_benar(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
            'force_change_password' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post('/ganti-password', [
            'current_password' => 'wrong-current-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue($user->fresh()->force_change_password);
    }

    public function test_ganti_password_validasi_minimal_8_karakter(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
            'force_change_password' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post('/ganti-password', [
            'current_password' => 'old-password-123',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->force_change_password);
    }

    public function test_ganti_password_validasi_harus_berbeda_dari_password_lama(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
            'force_change_password' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post('/ganti-password', [
            'current_password' => 'old-password-123',
            'password' => 'old-password-123',
            'password_confirmation' => 'old-password-123',
        ]);

        $response->assertSessionHasErrors(['password' => 'Password baru tidak boleh sama dengan password lama.']);
        $this->assertTrue($user->fresh()->force_change_password);
    }

    public function test_ganti_password_berhasil_dan_force_change_password_menjadi_false(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
            'force_change_password' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post('/ganti-password', [
            'current_password' => 'old-password-123',
            'password' => 'new-secret-password-456',
            'password_confirmation' => 'new-secret-password-456',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success', 'Password berhasil diperbarui. Selamat datang!');

        $fresh = $user->fresh();
        $this->assertFalse($fresh->force_change_password);
        $this->assertTrue(Hash::check('new-secret-password-456', $fresh->password));
    }

    public function test_hak_akses_admin_bisa_akses_kamar_tetapi_403_ke_pemilik(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        // Route admin berhasil
        $responseAdmin = $this->actingAs($admin)->get('/kamar');
        $responseAdmin->assertStatus(200);

        // Buat test route dummy pemilik untuk memverifikasi middleware group pemilik
        Route::get('/testing-khusus-pemilik', function () {
            return 'halaman pemilik';
        })->middleware(['auth', 'force.change', 'role:pemilik']);

        $responsePemilik = $this->actingAs($admin)->get('/testing-khusus-pemilik');
        $responsePemilik->assertStatus(403);
    }

    public function test_hak_akses_pemilik_bisa_dashboard_tetapi_403_ke_kamar_admin(): void
    {
        $pemilik = User::factory()->create([
            'role' => 'pemilik',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        // Dashboard pemilik berhasil
        $responseDashboard = $this->actingAs($pemilik)->get('/dashboard');
        $responseDashboard->assertStatus(200);
        $responseDashboard->assertSee('Dashboard Pemilik Kos');

        // Akses route admin ditolak 403
        $responseAdmin = $this->actingAs($pemilik)->get('/kamar');
        $responseAdmin->assertStatus(403);
    }

    public function test_hak_akses_penghuni_ditolak_403_ke_admin_dan_pemilik(): void
    {
        $penghuni = User::factory()->create([
            'role' => 'penghuni',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $responseAdmin = $this->actingAs($penghuni)->get('/kamar');
        $responseAdmin->assertStatus(403);

        Route::get('/testing-khusus-pemilik-2', function () {
            return 'halaman pemilik';
        })->middleware(['auth', 'force.change', 'role:pemilik']);

        $responsePemilik = $this->actingAs($penghuni)->get('/testing-khusus-pemilik-2');
        $responsePemilik->assertStatus(403);
    }

    public function test_check_role_mendukung_multi_role(): void
    {
        Route::get('/testing-multi-role', function () {
            return 'bisa diakses admin atau pemilik';
        })->middleware(['auth', 'force.change', 'role:admin,pemilik']);

        $admin = User::factory()->create(['role' => 'admin', 'force_change_password' => false, 'is_active' => true]);
        $pemilik = User::factory()->create(['role' => 'pemilik', 'force_change_password' => false, 'is_active' => true]);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'force_change_password' => false, 'is_active' => true]);

        // Admin bisa
        $this->actingAs($admin)->get('/testing-multi-role')->assertStatus(200);

        // Pemilik bisa
        $this->actingAs($pemilik)->get('/testing-multi-role')->assertStatus(200);

        // Penghuni 403
        $this->actingAs($penghuni)->get('/testing-multi-role')->assertStatus(403);
    }

    public function test_user_model_role_helper_methods(): void
    {
        $pemilik = User::factory()->make(['role' => 'pemilik']);
        $admin = User::factory()->make(['role' => 'admin']);
        $penghuni = User::factory()->make(['role' => 'penghuni']);

        $this->assertTrue($pemilik->isPemilik());
        $this->assertFalse($pemilik->isAdmin());
        $this->assertFalse($pemilik->isPenghuni());

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isPemilik());

        $this->assertTrue($penghuni->isPenghuni());
        $this->assertFalse($penghuni->isPemilik());
    }

    public function test_akun_nonaktif_secara_runtime_langsung_ditolak_pada_rute_auth(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'force_change_password' => false,
        ]);

        $this->actingAs($user);

        // Dinonaktifkan oleh admin/pemilik
        $user->is_active = false;
        $user->save();

        // Akses route di routes/auth.php
        $response = $this->get('/ganti-password');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Akun Anda telah dinonaktifkan. Hubungi pengelola kos.',
        ]);
    }

    public function test_user_wajib_ganti_password_tidak_bisa_bypass_lewat_put_password_breeze(): void
    {
        $user = User::factory()->create([
            'force_change_password' => true,
            'is_active' => true,
        ]);

        // Coba bypass via PUT /password
        $response = $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect(route('password.change'));
        $response->assertSessionHas('warning', 'Anda wajib mengganti password sebelum melanjutkan.');
    }
}
