<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan_listrik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sewa_id')->constrained('sewa');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->bigInteger('nominal_tagihan');
            $table->date('tanggal_bayar')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->enum('status_tagihan', ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak'])->default('belum_bayar');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['sewa_id', 'bulan', 'tahun'], 'unik_tagihan_per_bulan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_listrik');
    }
};
