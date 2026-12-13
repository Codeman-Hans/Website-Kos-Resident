<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom force_change_password
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'force_change_password')) {
                $table->boolean('force_change_password')->default(false)->after('is_active');
            }
        });

        // 2. Ubah enum role: tambah nilai 'pemilik'
        // MySQL tidak bisa langsung ALTER ENUM via Blueprint, harus raw SQL.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('pemilik','admin','penghuni') NOT NULL DEFAULT 'penghuni'");
        }
    }

    public function down(): void
    {
        // Kembalikan enum ke semula (hapus pemilik)
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE users SET role = 'admin' WHERE role = 'pemilik'");
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','penghuni') NOT NULL DEFAULT 'penghuni'");
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'force_change_password')) {
                $table->dropColumn('force_change_password');
            }
        });
    }
};
