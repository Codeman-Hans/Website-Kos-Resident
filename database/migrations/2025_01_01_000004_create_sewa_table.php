<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sewa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->unique()->constrained('pengajuan');
            $table->foreignId('kamar_id')->constrained('kamar');
            $table->foreignId('penghuni_id')->constrained('penghuni');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->bigInteger('harga_sewa');
            $table->enum('pola_bayar', ['tahunan', 'semester', 'bulanan'])->default('bulanan');
            $table->enum('status_sewa', ['aktif', 'selesai'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sewa');
    }
};
