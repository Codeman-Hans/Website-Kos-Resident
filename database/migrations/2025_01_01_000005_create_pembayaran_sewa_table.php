<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_sewa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sewa_id')->constrained('sewa');
            $table->date('tanggal_bayar');
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->bigInteger('nominal');
            $table->string('bukti_transfer')->nullable();
            $table->enum('status_verifikasi', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['sewa_id', 'periode_mulai', 'periode_selesai'], 'unik_periode_pembayaran');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_sewa');
    }
};
