<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PenghuniPortalController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// ====== Halaman PUBLIK untuk CALON PENGHUNI (tanpa login) ======
Route::get('/', [PublicController::class, 'kamar'])->name('public.kamar');
Route::get('/detail-kamar/{kamar}', [PublicController::class, 'detailKamar'])->name('public.kamar.detail');
Route::get('/ajukan-sewa', [PublicController::class, 'formPengajuan'])->name('public.pengajuan.form');
Route::post('/ajukan-sewa', [PublicController::class, 'kirimPengajuan'])
    ->middleware('throttle:10,1') // batasi spam: maksimal 10 pengiriman per menit per IP
    ->name('public.pengajuan.kirim');
Route::get('/lacak-pengajuan', [PublicController::class, 'formLacakPengajuan'])->name('public.pengajuan.lacak');
Route::post('/lacak-pengajuan', [PublicController::class, 'prosesLacakPengajuan'])
    ->middleware('throttle:5,1') // proteksi brute force: maksimal 5 pencarian per menit per IP
    ->name('public.pengajuan.proses-lacak');

// Dashboard: tampilannya otomatis beda untuk pemilik, admin & penghuni (lihat DashboardController)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'active', 'force.change'])
    ->name('dashboard');

// ====== Halaman khusus PEMILIK (butuh login + active + force.change + role pemilik) ======
Route::middleware(['auth', 'active', 'force.change', 'role:pemilik'])->prefix('pemilik')->name('pemilik.')->group(function () {
    Route::get('/laporan', [\App\Http\Controllers\PemilikController::class, 'laporan'])->name('laporan');
    Route::get('/kamar', [\App\Http\Controllers\PemilikController::class, 'rekapKamar'])->name('kamar');
    Route::get('/penghuni', [\App\Http\Controllers\PemilikController::class, 'rekapPenghuni'])->name('penghuni');

    // Kelola Akun Admin
    Route::get('/admin', [\App\Http\Controllers\PemilikController::class, 'adminIndex'])->name('admin.index');
    Route::get('/admin/create', [\App\Http\Controllers\PemilikController::class, 'adminCreate'])->name('admin.create');
    Route::post('/admin', [\App\Http\Controllers\PemilikController::class, 'adminStore'])->name('admin.store');
    Route::get('/admin/{admin}/edit', [\App\Http\Controllers\PemilikController::class, 'adminEdit'])->name('admin.edit');
    Route::put('/admin/{admin}', [\App\Http\Controllers\PemilikController::class, 'adminUpdate'])->name('admin.update');
    Route::patch('/admin/{admin}/toggle-active', [\App\Http\Controllers\PemilikController::class, 'adminToggleActive'])->name('admin.toggle-active');
});

// ====== Halaman Pengeluaran Kos (bisa diakses ADMIN dan PEMILIK) ======
Route::middleware(['auth', 'active', 'force.change', 'role:admin,pemilik'])->group(function () {
    Route::resource('pengeluaran_kos', \App\Http\Controllers\PengeluaranKosController::class)->parameters([
        'pengeluaran_kos' => 'pengeluaran_kos'
    ]);
});

// ====== Halaman khusus ADMIN (butuh login + active + force.change + role admin) ======
Route::middleware(['auth', 'active', 'force.change', 'role:admin'])->group(function () {
    Route::resource('kamar', \App\Http\Controllers\KamarController::class);
    Route::delete('kamar/{kamar}/foto', [\App\Http\Controllers\KamarController::class, 'destroyFoto'])->name('kamar.foto.destroy');
    Route::patch('kamar/{kamar}/foto/{foto}/utama', [\App\Http\Controllers\KamarController::class, 'setFotoUtama'])->name('kamar.foto.utama');
    Route::patch('kamar/{kamar}/foto/{foto}/urutan', [\App\Http\Controllers\KamarController::class, 'updateUrutanFoto'])->name('kamar.foto.urutan');
    Route::delete('kamar/{kamar}/foto/{foto}', [\App\Http\Controllers\KamarController::class, 'destroyFotoItem'])->name('kamar.foto.item.destroy');

    // Galeri Properti & Fasilitas Bersama (Admin)
    Route::get('galeri-properti', [\App\Http\Controllers\GaleriPropertiController::class, 'index'])->name('galeri_properti.index');
    Route::post('galeri-properti', [\App\Http\Controllers\GaleriPropertiController::class, 'store'])->name('galeri_properti.store');
    Route::patch('galeri-properti/{galeri}/utama', [\App\Http\Controllers\GaleriPropertiController::class, 'setUtama'])->name('galeri_properti.utama');
    Route::patch('galeri-properti/{galeri}/urutan', [\App\Http\Controllers\GaleriPropertiController::class, 'updateUrutan'])->name('galeri_properti.urutan');
    Route::delete('galeri-properti/{galeri}', [\App\Http\Controllers\GaleriPropertiController::class, 'destroy'])->name('galeri_properti.destroy');
    Route::resource('pengajuan', \App\Http\Controllers\PengajuanController::class);
    Route::post('/pengajuan/{pengajuan}/acc', [\App\Http\Controllers\PengajuanController::class, 'acc'])->name('pengajuan.acc');
    Route::post('/pengajuan/{pengajuan}/tolak', [\App\Http\Controllers\PengajuanController::class, 'tolak'])->name('pengajuan.tolak');
    Route::resource('penghuni', \App\Http\Controllers\PenghuniController::class);
    Route::post('/penghuni/{penghuni}/reset-password', [\App\Http\Controllers\PenghuniController::class, 'resetPassword'])->name('penghuni.reset-password');
    Route::resource('sewa', \App\Http\Controllers\SewaController::class);
    Route::post('/sewa/{sewa}/checkout', [\App\Http\Controllers\SewaController::class, 'checkout'])->name('sewa.checkout');
    Route::get('/monitoring-pembayaran', [\App\Http\Controllers\SewaController::class, 'monitoringPembayaran'])->name('monitoring.pembayaran');
    Route::post('/monitoring-pembayaran/{pembayaran_sewa}/rekonsiliasi', [\App\Http\Controllers\PembayaranSewaController::class, 'rekonsiliasi'])->name('monitoring.rekonsiliasi');
    Route::resource('pembayaran_sewa', \App\Http\Controllers\PembayaranSewaController::class);
    Route::post('/pembayaran_sewa/{pembayaran_sewa}/verifikasi', [\App\Http\Controllers\PembayaranSewaController::class, 'verifikasi'])->name('pembayaran_sewa.verifikasi');
    Route::resource('tagihan_listrik', \App\Http\Controllers\TagihanListrikController::class);
    Route::post('/tagihan_listrik/{tagihan_listrik}/verifikasi', [\App\Http\Controllers\TagihanListrikController::class, 'verifikasi'])->name('tagihan_listrik.verifikasi');
    Route::resource('komplain_fasilitas', \App\Http\Controllers\KomplainFasilitasController::class)->parameters([
        'komplain_fasilitas' => 'komplain_fasilitas'
    ]);
    Route::patch('/komplain_fasilitas/{komplain_fasilitas}/status', [\App\Http\Controllers\KomplainFasilitasController::class, 'updateStatus'])->name('komplain_fasilitas.status');
});

// ====== Portal khusus PENGHUNI (butuh login + active + force.change + role penghuni) ======
Route::middleware(['auth', 'active', 'force.change', 'role:penghuni'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/pembayaran/create', [PenghuniPortalController::class, 'bayarSewaForm'])->name('pembayaran.create');
    Route::post('/pembayaran', [PenghuniPortalController::class, 'bayarSewaStore'])->name('pembayaran.store');
    Route::get('/tagihan-listrik', [PenghuniPortalController::class, 'tagihanIndex'])->name('tagihan.index');
    Route::post('/tagihan/{tagihan}/bayar', [PenghuniPortalController::class, 'bayarTagihan'])->name('tagihan.bayar');
    Route::get('/komplain/create', [PenghuniPortalController::class, 'komplainForm'])->name('komplain.create');
    Route::post('/komplain', [PenghuniPortalController::class, 'komplainStore'])->name('komplain.store');
});

Route::middleware(['auth', 'active', 'force.change'])->group(function () {
    Route::get('/berkas/bukti-sewa/{pembayaran_sewa}', [\App\Http\Controllers\BerkasController::class, 'buktiSewa'])->name('berkas.bukti-sewa');
    Route::get('/berkas/bukti-listrik/{tagihan_listrik}', [\App\Http\Controllers\BerkasController::class, 'buktiListrik'])->name('berkas.bukti-listrik');
    Route::get('/berkas/komplain/{komplain_fasilitas}', [\App\Http\Controllers\BerkasController::class, 'fotoKomplain'])->name('berkas.foto-komplain');

    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [\App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
