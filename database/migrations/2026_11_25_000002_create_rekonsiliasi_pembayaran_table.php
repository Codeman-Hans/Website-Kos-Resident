<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekonsiliasi_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sewa_id')->constrained('sewa')->restrictOnDelete();
            $table->foreignId('pembayaran_sewa_id')->constrained('pembayaran_sewa')->restrictOnDelete();
            $table->date('siklus_mulai');
            $table->date('siklus_selesai');
            $table->text('catatan_pemeriksaan');
            $table->json('riwayat_koreksi')->nullable();
            $table->foreignId('diperiksa_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('diperiksa_at');
            $table->timestamps();

            $table->unique('pembayaran_sewa_id', 'unik_rekonsiliasi_pembayaran');
            $table->unique(['sewa_id', 'siklus_mulai', 'siklus_selesai'], 'unik_rekonsiliasi_siklus');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekonsiliasi_pembayaran');
    }
};
