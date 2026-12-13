<?php

namespace Database\Seeders;

use App\Models\Kamar;
use App\Models\KomplainFasilitas;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\PengeluaranKos;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil admin yang sudah dibuat AdminSeeder (kalau belum ada, bikin dulu)
        $admin = User::where('role', 'admin')->first();
        if (!$admin) {
            $admin = User::create([
                'nama'      => 'Admin Kos',
                'email'     => 'admin@koskos.com',
                'password'  => Hash::make('admin'),
                'role'      => 'admin',
                'is_active' => true,
            ]);
        }

        // ===== 1. KAMAR (3 kamar, 3 status berbeda) =====
        $kamar1 = Kamar::create([
            'nomor_kamar'     => 'A1',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur, lemari, kipas angin',
            'harga_per_bulan' => 800000,
            'status_kamar'    => 'terisi',
        ]);

        $kamar2 = Kamar::create([
            'nomor_kamar'     => 'A2',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur, lemari, kipas angin',
            'harga_per_bulan' => 800000,
            'status_kamar'    => 'tersedia',
        ]);

        $kamar3 = Kamar::create([
            'nomor_kamar'     => 'B1',
            'tipe_kamar'      => 'VIP (AC)',
            'fasilitas'       => 'Kasur, lemari, AC, kamar mandi dalam',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'maintenance',
        ]);

        // ===== 2. PENGAJUAN (2 pengajuan) =====
        $pengajuan1 = Pengajuan::create([
            'kamar_id'          => $kamar1->id,
            'nama_calon'        => 'Budi Santoso',
            'no_hp'             => '081234567890',
            'email'             => 'budi@gmail.com',
            'keterangan'        => 'Butuh kamar mulai awal bulan depan',
            'tanggal_pengajuan' => now()->subDays(20),
            'rencana_masuk'     => now()->subDays(10),
            'status_pengajuan'  => 'disetujui',
            'diproses_oleh'     => $admin->id,
            'diproses_at'       => now()->subDays(18),
        ]);

        $pengajuan2 = Pengajuan::create([
            'kamar_id'          => $kamar2->id,
            'nama_calon'        => 'Siti Aminah',
            'no_hp'             => '081298765432',
            'email'             => 'siti@gmail.com',
            'keterangan'        => 'Apakah boleh bawa hewan peliharaan?',
            'tanggal_pengajuan' => now()->subDays(2),
            'rencana_masuk'     => now()->addDays(5),
            'status_pengajuan'  => 'menunggu',
        ]);

        // ===== 3. USERS (akun penghuni) + PENGHUNI =====
        $userPenghuni1 = User::create([
            'nama'      => 'Budi Santoso',
            'email'     => 'budi@gmail.com',
            'password'  => Hash::make('081234567890'),
            'role'      => 'penghuni',
            'is_active' => true,
        ]);

        $penghuni1 = Penghuni::create([
            'user_id'        => $userPenghuni1->id,
            'nama_lengkap'   => 'Budi Santoso',
            'nik'            => '3271010101990001',
            'no_hp'          => '081234567890',
            'alamat_asal'    => 'Jl. Merdeka No. 10, Bandung',
            'kontak_darurat' => '081211112222 (Ibu Ani)',
        ]);

        // ===== 4. SEWA (kontrak dari pengajuan yang sudah disetujui) =====
        $sewa1 = Sewa::create([
            'pengajuan_id'    => $pengajuan1->id,
            'kamar_id'        => $kamar1->id,
            'penghuni_id'     => $penghuni1->id,
            'tanggal_mulai'   => now()->subDays(10),
            'tanggal_selesai' => null,
            'harga_sewa'      => 800000,
            'pola_bayar'      => 'bulanan',
            'status_sewa'     => 'aktif',
        ]);

        // ===== 5. PEMBAYARAN_SEWA (riwayat bayar sewa) =====
        PembayaranSewa::create([
            'sewa_id'           => $sewa1->id,
            'tanggal_bayar'     => now()->subDays(10),
            'periode_mulai'     => now()->subDays(10),
            'periode_selesai'   => now()->addDays(20),
            'nominal'           => 800000,
            'bukti_transfer'    => 'bukti_bayar_budi_1.jpg',
            'status_verifikasi' => 'diterima',
            'catatan_admin'     => 'Pembayaran bulan pertama, sudah dicek.',
            'verified_by'       => $admin->id,
            'verified_at'       => now()->subDays(9),
        ]);

        // ===== 6. TAGIHAN_LISTRIK (per bulan) =====
        TagihanListrik::create([
            'sewa_id'         => $sewa1->id,
            'bulan'           => now()->month,
            'tahun'           => now()->year,
            'nominal_tagihan' => 75000,
            'status_tagihan'  => 'belum_bayar',
        ]);

        // ===== 7. KOMPLAIN_FASILITAS =====
        KomplainFasilitas::create([
            'sewa_id'           => $sewa1->id,
            'tanggal_lapor'     => now()->subDays(3),
            'deskripsi_masalah' => 'Kipas angin di kamar bunyi berisik',
            'status_penanganan' => 'diproses',
        ]);

        // ===== 8. PENGELUARAN_KOS =====
        PengeluaranKos::create([
            'user_id'    => $admin->id,
            'tanggal'    => now()->subDays(5),
            'kategori'   => 'Perbaikan',
            'nominal'    => 150000,
            'keterangan' => 'Service pompa air',
        ]);

        PengeluaranKos::create([
            'user_id'    => $admin->id,
            'tanggal'    => now()->subDays(1),
            'kategori'   => 'Kebersihan',
            'nominal'    => 50000,
            'keterangan' => 'Beli sabun & alat kebersihan',
        ]);
    }
}