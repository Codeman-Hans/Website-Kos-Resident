<?php

namespace Tests\Feature\Public;

use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalonPenghuniTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_daftar_kamar_publik_dapat_diakses_tanpa_login(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'     => 'A01',
            'tipe_kamar'      => 'VIP',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Kamar A01');
        $response->assertSee('VIP');
        $response->assertSee('1.200.000');
    }

    public function test_hanya_kamar_tersedia_yang_ditampilkan_di_publik(): void
    {
        $kamarTersedia = Kamar::factory()->create([
            'nomor_kamar'  => 'A101',
            'status_kamar' => 'tersedia',
        ]);

        $kamarTerisi = Kamar::factory()->create([
            'nomor_kamar'  => 'B202',
            'status_kamar' => 'terisi',
        ]);

        $kamarMaintenance = Kamar::factory()->create([
            'nomor_kamar'  => 'C303',
            'status_kamar' => 'maintenance',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Kamar A101');
        $response->assertDontSee('Kamar B202');
        $response->assertDontSee('Kamar C303');
    }

    public function test_halaman_form_pengajuan_dapat_diakses_dengan_kamar_terpilih(): void
    {
        $kamar = Kamar::factory()->create([
            'nomor_kamar'  => 'K-10',
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->get(route('public.pengajuan.form', ['kamar' => $kamar->id]));

        $response->assertStatus(200);
        $response->assertSee('Form Pengajuan Sewa Kamar');
        $response->assertSee('Kamar K-10');
    }

    public function test_calon_penghuni_berhasil_mengirim_pengajuan_sewa_valid(): void
    {
        $kamar = Kamar::factory()->create([
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Budi Prasetyo',
            'no_hp'             => '081234567890',
            'email'             => 'budi.calon@gmail.com',
            'rencana_masuk'     => now()->addDays(3)->toDateString(),
            'keterangan'        => 'Rencana sewa selama 1 tahun, bawa motor',
            // Mencoba spoofing nilai yang seharusnya ditentukan server:
            'status_pengajuan'  => 'disetujui',
            'tanggal_pengajuan' => '2020-01-01',
            'diproses_oleh'     => 999,
        ]);

        $response->assertRedirect(route('public.pengajuan.form'));
        $response->assertSessionHas('success');

        // Pastikan data tersimpan di database dan status/tanggal ditentukan mutlak oleh server
        $this->assertDatabaseHas('pengajuan', [
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Budi Prasetyo',
            'no_hp'             => '081234567890',
            'email'             => 'budi.calon@gmail.com',
            'status_pengajuan'  => 'menunggu',
            'tanggal_pengajuan' => now()->toDateString(),
            'diproses_oleh'     => null,
            'diproses_at'       => null,
        ]);
    }

    public function test_pengajuan_berhasil_dengan_email_kosong_karena_email_opsional(): void
    {
        $kamar = Kamar::factory()->create([
            'status_kamar' => 'tersedia',
        ]);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'      => $kamar->id,
            'nama_calon'    => 'Siti Rahma',
            'no_hp'         => '089876543210',
            'email'         => '', // kosong
            'rencana_masuk' => null,
            'keterangan'    => null,
        ]);

        $response->assertRedirect(route('public.pengajuan.form'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan', [
            'kamar_id'         => $kamar->id,
            'nama_calon'       => 'Siti Rahma',
            'email'            => null,
            'status_pengajuan' => 'menunggu',
        ]);
    }

    public function test_pengajuan_gagal_jika_kamar_berstatus_terisi_atau_maintenance(): void
    {
        $kamarTerisi = Kamar::factory()->create([
            'status_kamar' => 'terisi',
        ]);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamarTerisi->id,
            'nama_calon' => 'Calon Penyewa',
            'no_hp'      => '081234567890',
        ]);

        $response->assertSessionHasErrors('kamar_id');
        $this->assertDatabaseMissing('pengajuan', [
            'kamar_id'   => $kamarTerisi->id,
            'nama_calon' => 'Calon Penyewa',
        ]);
    }

    public function test_pengajuan_gagal_jika_kamar_berubah_status_menjadi_tidak_tersedia(): void
    {
        $kamar = Kamar::factory()->create([
            'status_kamar' => 'tersedia',
        ]);

        // Simulasikan kamar berubah status tepat saat validasi dijalankan
        $kamar->update(['status_kamar' => 'maintenance']);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Calon Lain',
            'no_hp'      => '081234567890',
        ]);

        $response->assertSessionHasErrors('kamar_id');
        $this->assertDatabaseCount('pengajuan', 0);
    }

    public function test_pengajuan_gagal_jika_format_nomor_hp_tidak_valid(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        // Kurang dari 8 digit
        $response1 = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Nama Valid',
            'no_hp'      => '12345',
        ]);
        $response1->assertSessionHasErrors('no_hp');

        // Mengandung huruf/karakter tidak valid
        $response2 = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Nama Valid',
            'no_hp'      => '0812-abcd-efgh',
        ]);
        $response2->assertSessionHasErrors('no_hp');
    }

    public function test_pengajuan_gagal_jika_rencana_masuk_tanggal_lampau(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'      => $kamar->id,
            'nama_calon'    => 'Nama Valid',
            'no_hp'         => '081234567890',
            'rencana_masuk' => now()->subDay()->toDateString(), // kemarin
        ]);

        $response->assertSessionHasErrors('rencana_masuk');
    }

    public function test_pengajuan_gagal_jika_email_sudah_digunakan_user_lain(): void
    {
        // Buat akun user yang sudah ada
        User::factory()->create([
            'email' => 'user.lama@koskos.com',
        ]);

        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $response = $this->post(route('public.pengajuan.kirim'), [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Nama Baru',
            'no_hp'      => '081234567890',
            'email'      => 'user.lama@koskos.com',
        ]);

        $response->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar sebagai akun pengguna kos. Gunakan email lain.']);
    }

    public function test_pengajuan_dibatasi_rate_limiting_throttle(): void
    {
        $kamar = Kamar::factory()->create(['status_kamar' => 'tersedia']);

        $payload = [
            'kamar_id'   => $kamar->id,
            'nama_calon' => 'Tester Spam',
            'no_hp'      => '081234567890',
        ];

        // Lakukan 10 pengiriman yang diizinkan (batas throttle:10,1)
        for ($i = 0; $i < 10; $i++) {
            $response = $this->post(route('public.pengajuan.kirim'), $payload);
            $response->assertStatus(302);
        }

        // Pengiriman ke-11 harus menghasilkan 429 Too Many Requests
        $response11 = $this->post(route('public.pengajuan.kirim'), $payload);
        $response11->assertStatus(429);
    }
}
