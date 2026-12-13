<?php

namespace Tests\Feature\Security;

use App\Models\Kamar;
use App\Models\KomplainFasilitas;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\PengeluaranKos;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Matriks Pengujian Keamanan Hak Akses dan Boundary Lintas Role (Tahap 9).
 * Menguji kepatuhan akses untuk 4 aktor:
 * 1. Guest (calon penghuni / tanpa login)
 * 2. Penghuni (login)
 * 3. Admin (login)
 * 4. Pemilik Kos (login)
 */
class RoleMatrixSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private User $admin;
    private User $penghuniUserA;
    private User $penghuniUserB;
    private Penghuni $penghuniA;
    private Penghuni $penghuniB;
    private Sewa $sewaA;
    private Sewa $sewaB;
    private PembayaranSewa $pembayaranA;
    private TagihanListrik $tagihanA;
    private KomplainFasilitas $komplainA;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        // 1. Pemilik Kos
        $this->pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        // 2. Admin Kos
        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        // 3. Penghuni A (dengan sewa aktif)
        $this->penghuniUserA = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $kamarA = Kamar::factory()->create(['nomor_kamar' => 'K-MTRX-A', 'status_kamar' => 'terisi']);
        $this->penghuniA = Penghuni::create([
            'user_id'      => $this->penghuniUserA->id,
            'nama_lengkap' => 'Penghuni Matrix A',
            'nik'          => '3201018888880001',
            'no_hp'        => '081234567881',
        ]);
        $pengajuanA = Pengajuan::create([
            'kamar_id'          => $kamarA->id,
            'nama_calon'        => 'Penghuni Matrix A',
            'no_hp'             => '081234567881',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewaA = Sewa::create([
            'pengajuan_id'    => $pengajuanA->id,
            'kamar_id'        => $kamarA->id,
            'penghuni_id'     => $this->penghuniA->id,
            'tanggal_mulai'   => '2026-01-01',
            'harga_sewa'      => 850000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        // File bukti privat Penghuni A
        $fileSewa = UploadedFile::fake()->image('bukti_sewa_a.jpg');
        $pathSewa = $fileSewa->store('bukti-transfer', 'local');
        $this->pembayaranA = PembayaranSewa::create([
            'sewa_id'           => $this->sewaA->id,
            'tanggal_bayar'     => '2026-01-05',
            'periode_mulai'     => '2026-01-01',
            'periode_selesai'   => '2026-01-31',
            'nominal'           => 850000,
            'bukti_transfer'    => $pathSewa,
            'status_verifikasi' => 'diterima',
        ]);

        $fileListrik = UploadedFile::fake()->image('bukti_listrik_a.png');
        $pathListrik = $fileListrik->store('bukti-transfer', 'local');
        $this->tagihanA = TagihanListrik::create([
            'sewa_id'         => $this->sewaA->id,
            'bulan'           => 1,
            'tahun'           => 2026,
            'nominal_tagihan' => 120000,
            'tanggal_bayar'   => '2026-01-10',
            'bukti_transfer'  => $pathListrik,
            'status_tagihan'  => 'lunas',
        ]);

        $fileKomplain = UploadedFile::fake()->image('foto_komplain_a.jpg');
        $pathKomplain = $fileKomplain->store('foto-komplain', 'local');
        $this->komplainA = KomplainFasilitas::create([
            'sewa_id'           => $this->sewaA->id,
            'tanggal_lapor'     => '2026-01-15',
            'deskripsi_masalah' => 'Kran air kamar mandi bocor',
            'foto_bukti'        => $pathKomplain,
            'status_penanganan' => 'dilaporkan',
        ]);

        // 4. Penghuni B (penghuni lain untuk uji isolasi cross-tenant)
        $this->penghuniUserB = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
        $kamarB = Kamar::factory()->create(['nomor_kamar' => 'K-MTRX-B', 'status_kamar' => 'terisi']);
        $this->penghuniB = Penghuni::create([
            'user_id'      => $this->penghuniUserB->id,
            'nama_lengkap' => 'Penghuni Matrix B',
            'nik'          => '3201018888880002',
            'no_hp'        => '081234567882',
        ]);
        $pengajuanB = Pengajuan::create([
            'kamar_id'          => $kamarB->id,
            'nama_calon'        => 'Penghuni Matrix B',
            'no_hp'             => '081234567882',
            'tanggal_pengajuan' => now()->toDateString(),
            'status_pengajuan'  => 'disetujui',
        ]);
        $this->sewaB = Sewa::create([
            'pengajuan_id'    => $pengajuanB->id,
            'kamar_id'        => $kamarB->id,
            'penghuni_id'     => $this->penghuniB->id,
            'tanggal_mulai'   => '2026-02-01',
            'harga_sewa'      => 900000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);
    }

    // ==========================================
    // 1. Matriks Akses Tamu / Guest (Tanpa Login)
    // ==========================================

    public function test_tamu_bisa_mengakses_halaman_publik(): void
    {
        $this->get(route('public.kamar'))->assertOk();
        $this->get(route('public.pengajuan.form'))->assertOk();
        $this->get(route('login'))->assertOk();
    }

    public function test_tamu_dialihkan_ke_login_pada_seluruh_rute_terproteksi(): void
    {
        $ruteTerproteksi = [
            route('dashboard'),
            route('pemilik.laporan'),
            route('pemilik.admin.index'),
            route('pengeluaran_kos.index'),
            route('kamar.index'),
            route('pengajuan.index'),
            route('penghuni.index'),
            route('sewa.index'),
            route('pembayaran_sewa.index'),
            route('tagihan_listrik.index'),
            route('komplain_fasilitas.index'),
            route('portal.pembayaran.create'),
            route('portal.komplain.create'),
            route('berkas.bukti-sewa', $this->pembayaranA->id),
            route('berkas.bukti-listrik', $this->tagihanA->id),
            route('berkas.foto-komplain', $this->komplainA->id),
            route('profile.edit'),
        ];

        foreach ($ruteTerproteksi as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    // ==========================================
    // 2. Matriks Akses Penghuni
    // ==========================================

    public function test_penghuni_bisa_mengakses_portal_dan_dashboard_sendiri(): void
    {
        $this->actingAs($this->penghuniUserA)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->penghuniUserA)->get(route('portal.pembayaran.create'))->assertOk();
        $this->actingAs($this->penghuniUserA)->get(route('portal.komplain.create'))->assertOk();
        $this->actingAs($this->penghuniUserA)->get(route('berkas.bukti-sewa', $this->pembayaranA->id))->assertOk();
        $this->actingAs($this->penghuniUserA)->get(route('berkas.bukti-listrik', $this->tagihanA->id))->assertOk();
        $this->actingAs($this->penghuniUserA)->get(route('berkas.foto-komplain', $this->komplainA->id))->assertOk();
    }

    public function test_penghuni_ditolak_403_dari_seluruh_rute_khusus_admin(): void
    {
        $ruteAdmin = [
            route('kamar.index'),
            route('kamar.create'),
            route('pengajuan.index'),
            route('penghuni.index'),
            route('sewa.index'),
            route('pembayaran_sewa.index'),
            route('tagihan_listrik.index'),
            route('komplain_fasilitas.index'),
        ];

        foreach ($ruteAdmin as $url) {
            $this->actingAs($this->penghuniUserA)->get($url)->assertForbidden();
        }
    }

    public function test_penghuni_ditolak_403_dari_rute_khusus_pemilik_dan_pengeluaran(): void
    {
        $this->actingAs($this->penghuniUserA)->get(route('pemilik.laporan'))->assertForbidden();
        $this->actingAs($this->penghuniUserA)->get(route('pemilik.admin.index'))->assertForbidden();
        $this->actingAs($this->penghuniUserA)->get(route('pengeluaran_kos.index'))->assertForbidden();
        $this->actingAs($this->penghuniUserA)->get(route('pengeluaran_kos.create'))->assertForbidden();
    }

    public function test_penghuni_ditolak_403_saat_mengakses_berkas_atau_tagihan_penghuni_lain(): void
    {
        // Penghuni B mencoba mengakses berkas sewa, tagihan listrik, dan foto komplain milik Penghuni A
        $this->actingAs($this->penghuniUserB)
            ->get(route('berkas.bukti-sewa', $this->pembayaranA->id))
            ->assertForbidden();

        $this->actingAs($this->penghuniUserB)
            ->get(route('berkas.bukti-listrik', $this->tagihanA->id))
            ->assertForbidden();

        $this->actingAs($this->penghuniUserB)
            ->get(route('berkas.foto-komplain', $this->komplainA->id))
            ->assertForbidden();

        // Penghuni B mencoba membayar tagihan listrik milik Penghuni A
        $file = UploadedFile::fake()->image('bukti_b.jpg');
        $this->actingAs($this->penghuniUserB)
            ->post(route('portal.tagihan.bayar', $this->tagihanA->id), ['bukti_transfer' => $file])
            ->assertForbidden();
    }

    // ==========================================
    // 3. Matriks Akses Admin
    // ==========================================

    public function test_admin_bisa_mengakses_rute_operasional_dan_pengeluaran(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('kamar.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('pengajuan.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('penghuni.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('sewa.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('pembayaran_sewa.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('tagihan_listrik.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('komplain_fasilitas.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('pengeluaran_kos.index'))->assertOk();

        // Admin bisa melihat semua berkas operasional
        $this->actingAs($this->admin)->get(route('berkas.bukti-sewa', $this->pembayaranA->id))->assertOk();
        $this->actingAs($this->admin)->get(route('berkas.bukti-listrik', $this->tagihanA->id))->assertOk();
        $this->actingAs($this->admin)->get(route('berkas.foto-komplain', $this->komplainA->id))->assertOk();
    }

    public function test_admin_ditolak_403_dari_rute_khusus_pemilik_dan_portal_penghuni(): void
    {
        // Rute khusus Pemilik
        $this->actingAs($this->admin)->get(route('pemilik.laporan'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.kamar'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.penghuni'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.admin.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.admin.create'))->assertForbidden();

        // Rute portal penghuni
        $this->actingAs($this->admin)->get(route('portal.pembayaran.create'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('portal.komplain.create'))->assertForbidden();
    }

    // ==========================================
    // 4. Matriks Akses Pemilik
    // ==========================================

    public function test_pemilik_bisa_mengakses_laporan_rekap_kelola_admin_dan_pengeluaran(): void
    {
        $this->actingAs($this->pemilik)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pemilik.laporan'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pemilik.kamar'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pemilik.penghuni'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pemilik.admin.index'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pemilik.admin.create'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pengeluaran_kos.index'))->assertOk();
        $this->actingAs($this->pemilik)->get(route('pengeluaran_kos.create'))->assertOk();

        // Pemilik bisa melihat berkas operasional
        $this->actingAs($this->pemilik)->get(route('berkas.bukti-sewa', $this->pembayaranA->id))->assertOk();
        $this->actingAs($this->pemilik)->get(route('berkas.bukti-listrik', $this->tagihanA->id))->assertOk();
        $this->actingAs($this->pemilik)->get(route('berkas.foto-komplain', $this->komplainA->id))->assertOk();
    }

    public function test_pemilik_ditolak_403_dari_rute_operasional_crud_admin(): void
    {
        // Pemilik hanya memantau via rekap, mutasi operasional khusus admin
        $ruteAdmin = [
            route('kamar.index'),
            route('kamar.create'),
            route('pengajuan.index'),
            route('penghuni.index'),
            route('sewa.index'),
            route('pembayaran_sewa.index'),
            route('tagihan_listrik.index'),
            route('komplain_fasilitas.index'),
        ];

        foreach ($ruteAdmin as $url) {
            $this->actingAs($this->pemilik)->get($url)->assertForbidden();
        }
    }

    // ==========================================
    // 5. Akun Nonaktif & Penggantian Password Wajib
    // ==========================================

    public function test_akun_dinonaktifkan_secara_runtime_langsung_ditolak_dan_terlogout(): void
    {
        $this->actingAs($this->admin);

        // Dinonaktifkan
        $this->admin->is_active = false;
        $this->admin->save();

        $response = $this->get(route('kamar.index'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_user_wajib_ganti_password_dicegat_pada_semua_rute_kecuali_ganti_password_dan_logout(): void
    {
        $adminBaru = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => true,
        ]);

        // Dicegat dari dashboard
        $this->actingAs($adminBaru)->get(route('dashboard'))
            ->assertRedirect(route('password.change'));

        // Dicegat dari rute operasional
        $this->actingAs($adminBaru)->get(route('kamar.index'))
            ->assertRedirect(route('password.change'));

        // Boleh mengakses halaman ganti password
        $this->actingAs($adminBaru)->get(route('password.change'))
            ->assertOk();

        // Boleh melakukan logout
        $this->actingAs($adminBaru)->post(route('logout'))
            ->assertRedirect('/');
        $this->assertGuest();
    }
}
