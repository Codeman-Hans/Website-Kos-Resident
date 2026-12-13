<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap7SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuni;
    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->penghuni = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
    }

    public function test_tamu_dialihkan_ke_login_saat_mengakses_area_pemilik_atau_pengeluaran(): void
    {
        $this->get(route('pemilik.laporan'))->assertRedirect(route('login'));
        $this->get(route('pemilik.admin.index'))->assertRedirect(route('login'));
        $this->get(route('pengeluaran_kos.index'))->assertRedirect(route('login'));
    }

    public function test_admin_dilarang_mengakses_rute_khusus_pemilik(): void
    {
        $this->actingAs($this->admin)->get(route('pemilik.laporan'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.kamar'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.penghuni'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.admin.index'))->assertForbidden();
    }

    public function test_penghuni_dilarang_mengakses_rute_khusus_pemilik_dan_pengeluaran(): void
    {
        $this->actingAs($this->penghuni)->get(route('pemilik.laporan'))->assertForbidden();
        $this->actingAs($this->penghuni)->get(route('pemilik.admin.index'))->assertForbidden();
        $this->actingAs($this->penghuni)->get(route('pengeluaran_kos.index'))->assertForbidden();
    }

    public function test_user_yang_wajib_ganti_password_dicegat_middleware(): void
    {
        $pemilikBaru = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => true,
        ]);

        $this->actingAs($pemilikBaru)->get(route('pemilik.laporan'))
            ->assertRedirect(route('password.change'));
    }
}
