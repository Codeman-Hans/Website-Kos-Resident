<?php

namespace Tests\Feature\Admin;

use App\Models\PengeluaranKos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengeluaranKosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pemilik;
    private User $penghuniUser;

    protected function setUp(): void
    {
        parent::setUp();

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

        $this->penghuniUser = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
    }

    public function test_admin_dapat_melihat_daftar_pengeluaran_kos(): void
    {
        PengeluaranKos::create([
            'user_id'    => $this->admin->id,
            'tanggal'    => '2026-01-10',
            'kategori'   => 'Kebersihan',
            'nominal'    => 150000,
            'keterangan' => 'Beli sapu dan pembersih lantai.',
        ]);

        $response = $this->actingAs($this->admin)->get(route('pengeluaran_kos.index'));

        $response->assertOk();
        $response->assertSee('Data Pengeluaran Operasional Kos');
        $response->assertSee('Kebersihan');
        $response->assertSee('Rp 150.000');
        $response->assertSee($this->admin->nama);
    }

    public function test_admin_dapat_menambah_pengeluaran_kos_dengan_pencatat_otomatis_server(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengeluaran_kos.store'), [
            'tanggal'    => now()->toDateString(),
            'kategori'   => 'Listrik & Air Umum',
            'nominal'    => 350000,
            'keterangan' => 'Tagihan PDAM kos bulan ini.',
            // Coba suntik user_id lain, harus diabaikan oleh server
            'user_id'    => 9999,
        ]);

        $response->assertRedirect(route('pengeluaran_kos.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengeluaran_kos', [
            'user_id'    => $this->admin->id, // Dipastikan id admin yang sedang login
            'kategori'   => 'Listrik & Air Umum',
            'nominal'    => 350000,
            'keterangan' => 'Tagihan PDAM kos bulan ini.',
        ]);
    }

    public function test_validasi_menolak_nominal_negatif_atau_nol(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengeluaran_kos.store'), [
            'tanggal'  => now()->toDateString(),
            'kategori' => 'Logistik',
            'nominal'  => 0,
        ]);

        $response->assertSessionHasErrors('nominal');
        $this->assertDatabaseCount('pengeluaran_kos', 0);

        $responseNegatif = $this->actingAs($this->admin)->post(route('pengeluaran_kos.store'), [
            'tanggal'  => now()->toDateString(),
            'kategori' => 'Logistik',
            'nominal'  => -50000,
        ]);

        $responseNegatif->assertSessionHasErrors('nominal');
        $this->assertDatabaseCount('pengeluaran_kos', 0);
    }

    public function test_validasi_menolak_tanggal_di_masa_depan(): void
    {
        $besok = now()->addDays(2)->toDateString();

        $response = $this->actingAs($this->admin)->post(route('pengeluaran_kos.store'), [
            'tanggal'  => $besok,
            'kategori' => 'Logistik',
            'nominal'  => 100000,
        ]);

        $response->assertSessionHasErrors('tanggal');
        $this->assertDatabaseCount('pengeluaran_kos', 0);
    }

    public function test_update_pengeluaran_tidak_mengubah_user_id_pencatat_asli(): void
    {
        // Pengeluaran dibuat oleh Admin 1
        $pengeluaran = PengeluaranKos::create([
            'user_id'    => $this->admin->id,
            'tanggal'    => '2026-01-05',
            'kategori'   => 'Perbaikan Fasilitas',
            'nominal'    => 200000,
            'keterangan' => 'Ganti kran kamar mandi umum.',
        ]);

        // Diedit oleh Pemilik
        $response = $this->actingAs($this->pemilik)->put(route('pengeluaran_kos.update', $pengeluaran->id), [
            'tanggal'    => '2026-01-06',
            'kategori'   => 'Perbaikan Fasilitas',
            'nominal'    => 250000,
            'keterangan' => 'Ganti kran & pipa air.',
            // Mencoba manipulasi user_id
            'user_id'    => $this->pemilik->id,
        ]);

        $response->assertRedirect(route('pengeluaran_kos.index'));
        $this->assertDatabaseHas('pengeluaran_kos', [
            'id'         => $pengeluaran->id,
            'user_id'    => $this->admin->id, // Pencatat asli TETAP Admin 1
            'nominal'    => 250000,
            'keterangan' => 'Ganti kran & pipa air.',
        ]);
    }

    public function test_admin_dan_pemilik_dapat_menghapus_pengeluaran(): void
    {
        $pengeluaran = PengeluaranKos::create([
            'user_id'  => $this->admin->id,
            'tanggal'  => '2026-01-05',
            'kategori' => 'Internet',
            'nominal'  => 300000,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('pengeluaran_kos.destroy', $pengeluaran->id));

        $response->assertRedirect(route('pengeluaran_kos.index'));
        $this->assertDatabaseMissing('pengeluaran_kos', ['id' => $pengeluaran->id]);
    }

    public function test_penghuni_dilarang_mengakses_pengeluaran_kos(): void
    {
        $response = $this->actingAs($this->penghuniUser)->get(route('pengeluaran_kos.index'));
        $response->assertForbidden();

        $responseStore = $this->actingAs($this->penghuniUser)->post(route('pengeluaran_kos.store'), [
            'tanggal'  => now()->toDateString(),
            'kategori' => 'Uji',
            'nominal'  => 100000,
        ]);
        $responseStore->assertForbidden();
    }
}
