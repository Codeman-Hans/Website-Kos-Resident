<?php

namespace Tests\Feature\Auth;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordRecoverySecurityTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, string $email, bool $isActive = true, bool $fcp = false): User
    {
        return User::create([
            'nama'                  => ucfirst($role) . ' Test',
            'email'                 => $email,
            'password'              => Hash::make('passwordLama12345'),
            'role'                  => $role,
            'is_active'             => $isActive,
            'force_change_password' => $fcp,
            'remember_token'        => Str::random(20),
        ]);
    }

    public function test_hanya_pemilik_aktif_dapat_meminta_reset_mandiri_sedangkan_admin_dan_penghuni_ditolak(): void
    {
        Notification::fake();

        $pemilik = $this->buatUser('pemilik', 'test@example.com');
        $admin = $this->buatUser('admin', 'admin@koskos.com');
        $penghuniUser = $this->buatUser('penghuni', 'budi@koskos.com');
        Penghuni::create([
            'user_id'      => $penghuniUser->id,
            'nama_lengkap' => 'Budi Asli',
            'nik'          => 'NIK-BUDI',
            'no_hp'        => '081234567890',
        ]);
        $inactivePemilik = $this->buatUser('pemilik', 'nonaktif@example.test', false);

        $rPemilik = $this->post('/forgot-password', ['email' => $pemilik->email]);
        $rAdmin = $this->post('/forgot-password', ['email' => $admin->email]);
        $rPenghuni = $this->post('/forgot-password', ['email' => $penghuniUser->email]);
        $rInactive = $this->post('/forgot-password', ['email' => $inactivePemilik->email]);
        $rUnknown = $this->post('/forgot-password', ['email' => 'tidak.ada@example.test']);

        $expectedMsg = $rPemilik->getSession()->get('status');
        $this->assertNotEmpty($expectedMsg);
        $this->assertSame($expectedMsg, $rAdmin->getSession()->get('status'));
        $this->assertSame($expectedMsg, $rPenghuni->getSession()->get('status'));
        $this->assertSame($expectedMsg, $rInactive->getSession()->get('status'));
        $this->assertSame($expectedMsg, $rUnknown->getSession()->get('status'));

        Notification::assertSentToTimes($pemilik, ResetPassword::class, 1);
        Notification::assertNotSentTo($admin, ResetPassword::class);
        Notification::assertNotSentTo($penghuniUser, ResetPassword::class);
        Notification::assertNotSentTo($inactivePemilik, ResetPassword::class);
    }

    public function test_permintaan_saat_mailer_log_tidak_menerbitkan_token_dan_tautan_login_disembunyikan(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);

        $this->get('/login')->assertOk()->assertDontSee('Lupa Password?');

        $pemilik = $this->buatUser('pemilik', 'pemilik.log@example.test');
        $resp = $this->post('/forgot-password', ['email' => $pemilik->email]);
        $resp->assertSessionHas('status');

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $pemilik->email]);
    }

    public function test_tautan_lupa_password_tampil_ketika_smtp_dikonfigurasi(): void
    {
        config([
            'mail.default'                 => 'smtp',
            'mail.mailers.smtp.host'       => 'smtp.gmail.com',
            'mail.mailers.smtp.username'   => 'test@example.com',
            'mail.mailers.smtp.password'   => 'dummy-app-password-for-test',
        ]);

        $this->get('/login')->assertOk()->assertSee('Lupa Password?');
    }

    public function test_pemilik_reset_password_login_baru_gagal_login_lama_dan_token_hangus(): void
    {
        Notification::fake();

        $pemilik = $this->buatUser('pemilik', '  test@example.com  ', true, true);
        // Simpan email ter-normalisasi di DB
        $pemilik->update(['email' => 'test@example.com']);
        $oldRemember = $pemilik->remember_token;

        $this->post('/forgot-password', ['email' => '  test@example.com  ']);

        $token = null;
        Notification::assertSentTo($pemilik, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $resp = $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => '  test@example.com  ',
            'password'              => 'PasswordBaruPemilik!2026',
            'password_confirmation' => 'PasswordBaruPemilik!2026',
        ]);

        $resp->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $pemilik->refresh();
        $this->assertTrue(Hash::check('PasswordBaruPemilik!2026', $pemilik->password));
        $this->assertFalse($pemilik->force_change_password);
        $this->assertNotSame($oldRemember, $pemilik->remember_token);

        // Password lama tidak berlaku
        $this->post('/login', [
            'email'    => 'test@example.com',
            'password' => 'passwordLama12345',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Password baru berhasil login
        $this->post('/login', [
            'email'    => 'test@example.com',
            'password' => 'PasswordBaruPemilik!2026',
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($pemilik);

        // Logout lalu pastikan token tidak bisa dipakai ulang
        $this->post('/logout');
        $this->post('/reset-password', [
            'token'                 => $token,
            'email'                 => 'test@example.com',
            'password'              => 'PasswordLain!2026',
            'password_confirmation' => 'PasswordLain!2026',
        ])->assertSessionHasErrors('email');
    }

    public function test_sesi_lama_pemilik_tidak_berlaku_setelah_password_direset(): void
    {
        $pemilik = $this->buatUser('pemilik', 'pemilik.sesi@example.test', true, false);

        // Simulasikan sesi login aktif pada browser lain dengan menyimpan password_hash_web lama di session
        $this->post('/login', [
            'email'    => $pemilik->email,
            'password' => 'passwordLama12345',
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($pemilik);

        // Simulasikan reset password dilakukan dari perangkat lain (mengubah hash di DB)
        $pemilik->update([
            'password'       => Hash::make('PasswordBaruDariDeviceLain!2026'),
            'remember_token' => Str::random(60),
        ]);
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // Permintaan berikutnya pada sesi lama harus ditolak AuthenticateSession dan diarahkan ke login
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_token_ditolak_jika_role_bukan_pemilik_nonaktif_atau_kedaluwarsa(): void
    {
        $admin = $this->buatUser('admin', 'admin.token@example.test', true);
        $adminToken = Password::createToken($admin);

        $this->post('/reset-password', [
            'token'                 => $adminToken,
            'email'                 => $admin->email,
            'password'              => 'PasswordBaru!2026',
            'password_confirmation' => 'PasswordBaru!2026',
        ])->assertSessionHasErrors('email');

        $pemilik = $this->buatUser('pemilik', 'pemilik.expired@example.test', true);
        $expiredToken = Password::createToken($pemilik);
        DB::table('password_reset_tokens')
            ->where('email', $pemilik->email)
            ->update(['created_at' => now()->subMinutes(120)]);

        $this->post('/reset-password', [
            'token'                 => $expiredToken,
            'email'                 => $pemilik->email,
            'password'              => 'PasswordBaru!2026',
            'password_confirmation' => 'PasswordBaru!2026',
        ])->assertSessionHasErrors('email');
    }

    public function test_throttle_dan_reset_admin_penghuni_serta_pemilik_admin_tetap_berfungsi(): void
    {
        Notification::fake();

        $pemilik = $this->buatUser('pemilik', 'pemilik.throttle@example.test');
        $this->post('/forgot-password', ['email' => $pemilik->email]);
        $this->post('/forgot-password', ['email' => $pemilik->email]);
        Notification::assertSentToTimes($pemilik, ResetPassword::class, 1);

        // Admin reset password Penghuni -> force_change_password = true
        $admin = $this->buatUser('admin', 'admin.reset.p@example.test');
        $penghuniUser = $this->buatUser('penghuni', 'p.adminreset@example.test', true, false);
        $penghuni = Penghuni::create([
            'user_id'      => $penghuniUser->id,
            'nama_lengkap' => 'Penghuni Reset',
            'nik'          => 'NIK-P-RESET',
            'no_hp'        => '081299998888',
        ]);

        $this->actingAs($admin)
            ->post(route('penghuni.reset-password', $penghuni))
            ->assertRedirect(route('penghuni.index'))
            ->assertSessionHas('reset_password_info');

        $this->assertTrue($penghuniUser->fresh()->force_change_password);

        $this->flushSession();
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // Pemilik update password Admin
        $this->actingAs($pemilik)
            ->put(route('pemilik.admin.update', $admin), [
                'nama'                  => $admin->nama,
                'email'                 => $admin->email,
                'password'              => 'AdminBaru!202678',
                'password_confirmation' => 'AdminBaru!202678',
                'is_active'             => '1',
            ])
            ->assertRedirect(route('pemilik.admin.index'));

        $this->assertTrue(Hash::check('AdminBaru!202678', $admin->fresh()->password));
    }
}
