<?php

namespace Tests\Unit\Helpers;

use App\Helpers\WhatsAppHelper;
use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppHelperTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalisasi_nomor_telepon_indonesia(): void
    {
        $this->assertSame('6281234567890', WhatsAppHelper::normalizePhone('081234567890'));
        $this->assertSame('6281234567890', WhatsAppHelper::normalizePhone('+62 812-3456-7890'));
        $this->assertSame('6281234567890', WhatsAppHelper::normalizePhone('6281234567890'));
        $this->assertSame('6281234567890', WhatsAppHelper::normalizePhone('812-3456-7890'));
        $this->assertNull(WhatsAppHelper::normalizePhone(null));
        $this->assertNull(WhatsAppHelper::normalizePhone(''));
        $this->assertNull(WhatsAppHelper::normalizePhone('12345'));
        $this->assertNull(WhatsAppHelper::normalizePhone('abc-def'));
    }

    public function test_build_url_mengembalikan_null_jika_nomor_tidak_valid_dan_encode_pesan_aman(): void
    {
        $this->assertNull(WhatsAppHelper::buildUrl('', 'Halo'));
        $this->assertNull(WhatsAppHelper::buildUrl('000', 'Halo'));

        $url = WhatsAppHelper::buildUrl('0812-3456-7890', 'Halo Budi & Ani: 100%!');
        $this->assertNotNull($url);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringContainsString('Halo%20Budi%20%26%20Ani%3A%20100%25%21', $url);
    }

    public function test_kelima_builder_pesan_dan_bebas_data_rahasia(): void
    {
        $kamar = Kamar::factory()->create(['nomor_kamar' => 'A1']);
        $user = User::factory()->create(['role' => 'penghuni', 'password' => bcrypt('Rahasia123!')]);
        $penghuni = Penghuni::create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Budi Santoso',
            'nik'          => '3201010101010001',
            'no_hp'        => '081299998888',
        ]);
        $pengajuan = Pengajuan::create([
            'kamar_id'          => $kamar->id,
            'nama_calon'        => 'Budi Santoso',
            'no_hp'             => '081299998888',
            'tanggal_pengajuan' => '2026-01-01',
            'status_pengajuan'  => 'disetujui',
            'kode_pengajuan_hash' => hash('sha256', 'SECRET-TRACKING-TOKEN'),
        ]);
        $sewa = Sewa::create([
            'pengajuan_id'  => $pengajuan->id,
            'kamar_id'      => $kamar->id,
            'penghuni_id'   => $penghuni->id,
            'tanggal_mulai' => '2026-01-15',
            'harga_sewa'    => 1000000,
            'pola_bayar'    => 'bulanan',
            'status_sewa'   => 'aktif',
        ]);
        $sewa->load(['penghuni', 'kamar']);

        $pembayaran = PembayaranSewa::create([
            'sewa_id'           => $sewa->id,
            'tanggal_bayar'     => '2026-01-15',
            'periode_mulai'     => '2026-01-15',
            'periode_selesai'   => '2026-02-14',
            'nominal'           => 1000000,
            'bukti_transfer'    => 'bukti-transfer/secret-file-123.jpg',
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Nominal terpotong biaya admin.',
        ]);
        $pembayaran->load('sewa.penghuni', 'sewa.kamar');

        $urls = [
            WhatsAppHelper::reminderJatuhTempo($sewa, '15 Jan - 14 Feb 2026', 1000000),
            WhatsAppHelper::reminderTunggakan($sewa, '15 Jan - 14 Feb 2026', 1000000, 5),
            WhatsAppHelper::reminderKurangBayar($sewa, '15 Jan - 14 Feb 2026', 750000, 1000000),
            WhatsAppHelper::konfirmasiDiterima($pembayaran),
            WhatsAppHelper::notifikasiDitolak($pembayaran),
        ];

        foreach ($urls as $url) {
            $this->assertNotNull($url);
            $this->assertStringStartsWith('https://wa.me/6281299998888?text=', $url);
            $decoded = rawurldecode($url);
            $this->assertStringNotContainsString('Rahasia123', $decoded);
            $this->assertStringNotContainsString('SECRET-TRACKING-TOKEN', $decoded);
            $this->assertStringNotContainsString('secret-file-123.jpg', $decoded);
            $this->assertStringNotContainsString('berkas/bukti-sewa', $decoded);
        }

        $this->assertStringContainsString('Nominal terpotong biaya admin.', rawurldecode($urls[4]));
        $this->assertStringContainsString('unggah ulang', rawurldecode($urls[4]));
    }
}
