<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSewaCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
    }

    private function createSewaAktif(?Penghuni $penghuni = null, array $sewaOverrides = []): Sewa
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'terisi']);

        if (! $penghuni) {
            $user = User::factory()->create([
                'role'                  => 'penghuni',
                'is_active'             => true,
                'force_change_password' => false,
                'remember_token'        => 'initial-token-' . Str::random(10),
            ]);

            $penghuni = Penghuni::create([
                'user_id'      => $user->id,
                'nama_lengkap' => 'Penghuni Checkout',
                'nik'          => '3201' . fake()->unique()->numerify('############'),
                'no_hp'        => '081234567890',
            ]);
        }

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => $penghuni->nama_lengkap,
            'no_hp'             => $penghuni->no_hp,
            'tanggal_pengajuan' => '2026-01-01',
            'status_pengajuan'  => 'disetujui',
        ]);

        return Sewa::create(array_merge([
            'pengajuan_id'    => $pengajuan->id,
            'kamar_id'        => $kamar->id,
            'penghuni_id'     => $penghuni->id,
            'tanggal_mulai'   => now()->subMonths(2)->toDateString(),
            'tanggal_selesai' => now()->addMonths(4)->toDateString(),
            'harga_sewa'      => 1000000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ], $sewaOverrides));
    }

    public function test_admin_dapat_melakukan_checkout_sewa_aktif_tunggal(): void
    {
        $sewa = $this->createSewaAktif();
        $user = $sewa->penghuni->user;
        $tokenLama = $user->remember_token;
        $tanggalSelesaiRencana = $sewa->tanggal_selesai;
        $tanggalCheckout = now()->subDays(2)->toDateString(); // boleh backdate

        // Simulasikan tabel sessions & sesi aktif pengguna jika belum tersedia di test DB
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function ($table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        DB::table('sessions')->insert([
            'id'            => 'sess-' . Str::random(20),
            'user_id'       => $user->id,
            'ip_address'    => '127.0.0.1',
            'user_agent'    => 'PHPUnit',
            'payload'       => base64_encode('test'),
            'last_activity' => time(),
        ]);

        config(['session.driver' => 'database']);

        $response = $this->actingAs($this->admin)->post(route('sewa.checkout', $sewa->id), [
            'tanggal_checkout' => $tanggalCheckout,
            'catatan_checkout' => 'Kunci lengkap, AC bersih.',
        ]);

        $response->assertRedirect(route('sewa.show', $sewa->id));
        $response->assertSessionHas('success');

        $freshSewa = $sewa->fresh();
        $this->assertSame('selesai', $freshSewa->status_sewa);
        $this->assertSame($tanggalCheckout, $freshSewa->tanggal_checkout);
        $this->assertSame('Kunci lengkap, AC bersih.', $freshSewa->catatan_checkout);
        $this->assertSame($tanggalSelesaiRencana, $freshSewa->tanggal_selesai);
        $this->assertSame('maintenance', $sewa->kamar->fresh()->status_kamar);

        $freshUser = $user->fresh();
        $this->assertFalse($freshUser->is_active);
        $this->assertNotSame($tokenLama, $freshUser->remember_token);

        if (Schema::hasTable('sessions')) {
            $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        }
    }

    public function test_checkout_tidak_dapat_dilakukan_dua_kali(): void
    {
        $sewa = $this->createSewaAktif();

        $this->actingAs($this->admin)->post(route('sewa.checkout', $sewa->id), [
            'tanggal_checkout' => now()->toDateString(),
            'catatan_checkout' => 'Checkout pertama',
        ])->assertRedirect(route('sewa.show', $sewa->id));

        $responseKedua = $this->actingAs($this->admin)->post(route('sewa.checkout', $sewa->id), [
            'tanggal_checkout' => now()->toDateString(),
            'catatan_checkout' => 'Checkout kedua',
        ]);

        $responseKedua->assertSessionHas('error');
        $this->assertSame('Checkout pertama', $sewa->fresh()->catatan_checkout);
    }

    public function test_validasi_tanggal_checkout_menolak_sebelum_tanggal_mulai_dan_masa_depan(): void
    {
        $sewa = $this->createSewaAktif();

        // Sebelum tanggal_mulai
        $this->actingAs($this->admin)->post(route('sewa.checkout', $sewa->id), [
            'tanggal_checkout' => now()->subMonths(3)->toDateString(),
        ])->assertSessionHasErrors('tanggal_checkout');

        // Masa depan
        $this->actingAs($this->admin)->post(route('sewa.checkout', $sewa->id), [
            'tanggal_checkout' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('tanggal_checkout');

        $this->assertSame('aktif', $sewa->fresh()->status_sewa);
    }

    public function test_checkout_multi_sewa_mempertahankan_akun_hingga_sewa_terakhir_selesai(): void
    {
        $sewaA = $this->createSewaAktif();
        $penghuni = $sewaA->penghuni;
        $user = $penghuni->user;
        $sewaB = $this->createSewaAktif($penghuni);

        // Checkout sewa A -> sewa B masih aktif, sehingga akun tetap aktif
        $this->actingAs($this->admin)->post(route('sewa.checkout', $sewaA->id), [
            'tanggal_checkout' => now()->toDateString(),
            'catatan_checkout' => 'Keluar kamar A',
        ])->assertRedirect(route('sewa.show', $sewaA->id));

        $this->assertSame('selesai', $sewaA->fresh()->status_sewa);
        $this->assertSame('maintenance', $sewaA->kamar->fresh()->status_kamar);
        $this->assertTrue($user->fresh()->is_active);

        // Checkout sewa B (terakhir) -> seluruh sewa aktif habis, akun dinonaktifkan
        $this->actingAs($this->admin)->post(route('sewa.checkout', $sewaB->id), [
            'tanggal_checkout' => now()->toDateString(),
            'catatan_checkout' => 'Keluar kamar B',
        ])->assertRedirect(route('sewa.show', $sewaB->id));

        $this->assertSame('selesai', $sewaB->fresh()->status_sewa);
        $this->assertSame('maintenance', $sewaB->kamar->fresh()->status_kamar);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_non_admin_tidak_dapat_melakukan_checkout(): void
    {
        $sewa = $this->createSewaAktif();
        $penghuniUser = $sewa->penghuni->user;
        $pemilik = User::factory()->create(['role' => 'pemilik', 'is_active' => true, 'force_change_password' => false]);

        $this->actingAs($penghuniUser)
            ->post(route('sewa.checkout', $sewa->id), ['tanggal_checkout' => now()->toDateString()])
            ->assertForbidden();

        $this->actingAs($pemilik)
            ->post(route('sewa.checkout', $sewa->id), ['tanggal_checkout' => now()->toDateString()])
            ->assertForbidden();

        $this->assertSame('aktif', $sewa->fresh()->status_sewa);
    }

    public function test_rollback_transaksi_checkout_jika_operasi_gagal_di_tengah_proses(): void
    {
        $sewa = $this->createSewaAktif();

        // Hapus kamar secara paksa / buat kondisi kamar gagal diupdate dengan trigger SQLite
        DB::statement('CREATE TRIGGER fail_kamar_maintenance BEFORE UPDATE ON kamar WHEN NEW.status_kamar = "maintenance" BEGIN SELECT RAISE(ABORT, "Simulasi kegagalan update kamar"); END;');

        try {
            try {
                $this->withoutExceptionHandling()
                    ->actingAs($this->admin)
                    ->post(route('sewa.checkout', $sewa->id), [
                        'tanggal_checkout' => now()->toDateString(),
                        'catatan_checkout' => 'Harus rollback',
                    ]);
            } catch (\Throwable) {
                // Diharapkan gagal karena trigger simulasi
            }
        } finally {
            DB::statement('DROP TRIGGER IF EXISTS fail_kamar_maintenance');
        }

        // Pastikan seluruh perubahan di-rollback: sewa tetap aktif, kamar tetap terisi, user tetap aktif
        $freshSewa = $sewa->fresh();
        $this->assertSame('aktif', $freshSewa->status_sewa);
        $this->assertNull($freshSewa->tanggal_checkout);
        $this->assertSame('terisi', $sewa->kamar->fresh()->status_kamar);
        $this->assertTrue($sewa->penghuni->user->fresh()->is_active);
    }
}
