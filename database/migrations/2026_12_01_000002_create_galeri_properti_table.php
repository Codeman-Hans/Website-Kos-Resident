<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galeri_properti', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 30)->default('properti'); // 'properti' | 'fasilitas_bersama'
            $table->string('kategori', 50)->nullable();
            $table->string('judul', 150)->nullable();
            $table->string('path');
            $table->boolean('is_utama')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['tipe', 'is_utama', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galeri_properti');
    }
};
