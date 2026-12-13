<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_404_error_page_renders_with_kos_residen_branding(): void
    {
        $response = $this->get('/halaman-tidak-ditemukan-404');

        $response->assertStatus(404)
            ->assertSee('KOS RESIDEN')
            ->assertSee('Error 404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_custom_403_error_page_renders_for_unauthorized_role(): void
    {
        $penghuni = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $response = $this->actingAs($penghuni)->get(route('galeri_properti.index'));

        $response->assertStatus(403)
            ->assertSee('KOS RESIDEN')
            ->assertSee('Error 403')
            ->assertSee('Akses Tidak Diizinkan')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_custom_500_error_view_renders_cleanly_without_sensitive_info(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString('KOS RESIDEN', $html);
        $this->assertStringContainsString('Error 500', $html);
        $this->assertStringContainsString('Terjadi Gangguan Sistem', $html);
        $this->assertStringContainsString('Kembali ke Beranda', $html);
        $this->assertStringNotContainsString('Stack trace', $html);
    }
}
