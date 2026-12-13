<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kamar_fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kamar_id')->constrained('kamar')->cascadeOnDelete();
            $table->string('path');
            $table->string('kategori', 50)->default('kamar');
            $table->string('keterangan', 150)->nullable();
            $table->boolean('is_utama')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['kamar_id', 'is_utama', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamar_fotos');
    }
};
