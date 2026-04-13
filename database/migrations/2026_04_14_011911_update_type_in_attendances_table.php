<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // Tambahkan ini

return new class extends Migration
{
    public function up(): void
    {
        // Mengubah ENUM untuk menambah tipe lembur
        DB::statement("ALTER TABLE attendances MODIFY COLUMN type ENUM('masuk', 'pulang', 'lembur_masuk', 'lembur_pulang') NOT NULL");
    }

    public function down(): void
    {
        // Mengembalikan ke ENUM awal jika rollback
        DB::statement("ALTER TABLE attendances MODIFY COLUMN type ENUM('masuk', 'pulang') NOT NULL");
    }
};