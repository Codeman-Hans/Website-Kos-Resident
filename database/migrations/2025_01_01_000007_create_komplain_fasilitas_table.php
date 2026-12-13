<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komplain_fasilitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sewa_id')->constrained('sewa');
            $table->date('tanggal_lapor');
            $table->text('deskripsi_masalah');
            $table->string('foto_bukti')->nullable();
            $table->enum('status_penanganan', ['dilaporkan', 'diproses', 'selesai'])->default('dilaporkan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komplain_fasilitas');
    }
};
