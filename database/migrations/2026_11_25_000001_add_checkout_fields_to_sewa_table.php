<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sewa', function (Blueprint $table) {
            $table->date('tanggal_checkout')->nullable()->after('tanggal_selesai');
            $table->text('catatan_checkout')->nullable()->after('tanggal_checkout');
        });
    }

    public function down(): void
    {
        Schema::table('sewa', function (Blueprint $table) {
            $table->dropColumn(['tanggal_checkout', 'catatan_checkout']);
        });
    }
};
