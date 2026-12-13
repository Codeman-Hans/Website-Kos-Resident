<?php

namespace Tests\Feature\Admin;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengajuanTest extends TestCase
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

    public function test_admin_dapat_melihat_daftar_pengajuan(): void
    {
        $kamar = Kamar::factory()->create();
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Pelamar 1',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->get(route('pengajuan.index'));

        $response->assertStatus(200);
        $response->assertSee('Calon Pelamar 1');
    }

    public function test_acc_berhasil_membuat_user_penghuni_sewa_dan_kamar_terisi(): void
    {
        $kamar = Kamar::factory()->create([
            'status_kamar'    => 'tersedia',
            'harga_per_bulan' => 900000,
        ]);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Dedi Santoso',
            'no_hp'             => '081234567890',
            'email'             => 'dedi@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'rencana_masuk'     => now()->addDays(2)->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $response->assertRedirect(route('pengajuan.index'));
        $response->assertSessionHas('success');

        // 1. Status pengajuan menjadi disetujui dan admin tercatat
        $pengajuan->refresh();
        $this->assertSame('disetujui', $pengajuan->status_pengajuan);
        $this->assertSame($this->admin->id, $pengajuan->diproses_oleh);
        $this->assertNotNull($pengajuan->diproses_at);

        // 2. Status kamar berubah menjadi terisi
        $kamar->refresh();
        $this->assertSame('terisi', $kamar->status_kamar);

        // 3. Akun User terbentuk dengan role penghuni dan force_change_password = true
        $userPenghuni = User::where('email', 'dedi@gmail.com')->first();
        $this->assertNotNull($userPenghuni);
        $this->assertSame('penghuni', $userPenghuni->role);
        $this->assertTrue($userPenghuni->force_change_password);
        $this->assertTrue($userPenghuni->is_active);

        // 4. Data Penghuni terbentuk
        $penghuni = Penghuni::where('user_id', $userPenghuni->id)->first();
        $this->assertNotNull($penghuni);
        $this->assertSame('Dedi Santoso', $penghuni->nama_lengkap);
        $this->assertSame('BELUM-ISI-' . $pengajuan->id, $penghuni->nik);

        // 5. Kontrak sewa aktif terbentuk
        $sewa = Sewa::where('pengajuan_id', $pengajuan->id)->first();
        $this->assertNotNull($sewa);
        $this->assertSame($kamar->id, $sewa->kamar_id);
        $this->assertSame($penghuni->id, $sewa->penghuni_id);
        $this->assertSame('aktif', $sewa->status_sewa);
        $this->assertEquals(900000, $sewa->harga_sewa);
    }

    public function test_acc_gagal_jika_pengajuan_sudah_disetujui_sebelumnya_mencegah_acc_ganda(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Ganda',
            'no_hp'             => '081234567890',
            'email'             => 'ganda@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        // ACC Pertama: Sukses
        $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        // Hitung data yang ada
        $userCount = User::where('email', 'ganda@gmail.com')->count();
        $this->assertSame(1, $userCount);

        // ACC Kedua (Percobaan Duplikat): Harus Gagal
        $responseKedua = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $responseKedua->assertSessionHas('error');
        // Tidak ada user kedua yang terbentuk
        $this->assertSame(1, User::where('email', 'ganda@gmail.com')->count());
    }

    public function test_acc_gagal_jika_pengajuan_sudah_ditolak_sebelumnya(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Ditolak',
            'no_hp'             => '081234567890',
            'email'             => 'ditolak@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'ditolak',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'ditolak@gmail.com']);
    }

    public function test_acc_gagal_dan_rollback_jika_kamar_sudah_terisi_atau_maintenance(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'maintenance']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Kamar Rusak',
            'no_hp'             => '081234567890',
            'email'             => 'rusak@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $response->assertSessionHas('error');

        // Rollback atomik: tidak ada user, penghuni, atau sewa parsial yang tersimpan
        $this->assertDatabaseMissing('users', ['email' => 'rusak@gmail.com']);
        $this->assertDatabaseMissing('sewa', ['pengajuan_id' => $pengajuan->id]);
        $this->assertSame('menunggu', $pengajuan->fresh()->status_pengajuan);
        $this->assertSame('maintenance', $kamar->fresh()->status_kamar);
    }

    public function test_acc_gagal_dan_rollback_jika_email_sudah_terdaftar_di_users(): void
    {
        // Buat user yang sudah eksis dengan email tertentu
        User::factory()->create(['email' => 'bentrok@gmail.com']);

        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Email Bentrok',
            'no_hp'             => '081234567890',
            'email'             => 'bentrok@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan->id));

        $response->assertSessionHas('error');

        // Status kamar tetap tersedia dan pengajuan tetap menunggu
        $this->assertSame('tersedia', $kamar->fresh()->status_kamar);
        $this->assertSame('menunggu', $pengajuan->fresh()->status_pengajuan);
        $this->assertDatabaseMissing('sewa', ['pengajuan_id' => $pengajuan->id]);
    }

    public function test_konflik_dua_pengajuan_kamar_yang_sama_hanya_satu_yang_berhasil_acc(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan1 = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Pelamar Pertama',
            'no_hp'             => '081111111111',
            'email'             => 'pelamar1@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Pelamar Kedua',
            'no_hp'             => '082222222222',
            'email'             => 'pelamar2@gmail.com',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        // ACC Pelamar 1: Berhasil
        $res1 = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan1->id));
        $res1->assertSessionHas('success');
        $this->assertSame('disetujui', $pengajuan1->fresh()->status_pengajuan);
        $this->assertSame('terisi', $kamar->fresh()->status_kamar);

        // ACC Pelamar 2: Harus Gagal karena kamar sudah terisi
        $res2 = $this->actingAs($this->admin)->post(route('pengajuan.acc', $pengajuan2->id));
        $res2->assertSessionHas('error');
        $this->assertSame('menunggu', $pengajuan2->fresh()->status_pengajuan);
        $this->assertDatabaseMissing('users', ['email' => 'pelamar2@gmail.com']);
    }

    public function test_tolak_pengajuan_berhasil_kamar_tetap_tersedia(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Ditolak',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengajuan.tolak', $pengajuan->id));

        $response->assertRedirect(route('pengajuan.index'));
        $response->assertSessionHas('success');

        $pengajuan->refresh();
        $this->assertSame('ditolak', $pengajuan->status_pengajuan);
        $this->assertSame($this->admin->id, $pengajuan->diproses_oleh);
        $this->assertNotNull($pengajuan->diproses_at);

        // Kamar tetap tersedia
        $this->assertSame('tersedia', $kamar->fresh()->status_kamar);
    }

    public function test_tolak_pengajuan_gagal_jika_sudah_diproses_sebelumnya(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Tolak Ganda',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        // Tolak pertama: sukses
        $this->actingAs($this->admin)->post(route('pengajuan.tolak', $pengajuan->id));

        // Tolak kedua: ditolak
        $responseKedua = $this->actingAs($this->admin)->post(route('pengajuan.tolak', $pengajuan->id));
        $responseKedua->assertSessionHas('error');
    }

    public function test_non_admin_ditolak_403_saat_mencoba_acc_atau_tolak(): void
    {
        $kamar = Kamar::factory()->create();
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Calon Tes Otorisasi',
            'no_hp'             => '081234567890',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'menunggu',
        ]);

        $responseAcc = $this->actingAs($this->penghuniUser)->post(route('pengajuan.acc', $pengajuan->id));
        $responseAcc->assertStatus(403);

        $responseTolak = $this->actingAs($this->penghuniUser)->post(route('pengajuan.tolak', $pengajuan->id));
        $responseTolak->assertStatus(403);
    }
}
