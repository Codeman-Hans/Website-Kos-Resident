<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'nama' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->nama);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'nama' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_pemilik_admin_dan_penghuni_dilarang_menghapus_akun_mandiri(): void
    {
        $roles = ['pemilik', 'admin', 'penghuni'];

        foreach ($roles as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'is_active' => true,
                'force_change_password' => false,
            ]);

            $response = $this
                ->actingAs($user)
                ->delete('/profile', [
                    'password' => 'password',
                ]);

            $response->assertForbidden();
            $this->assertNotNull($user->fresh(), "Akun role {$role} seharusnya tidak dapat dihapus mandiri.");
        }
    }
}
