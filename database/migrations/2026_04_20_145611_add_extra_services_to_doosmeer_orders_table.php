<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('doosmeer_orders', function (Blueprint $table) {
            // Kita gunakan JSON agar bisa menampung array of UUIDs
            // Letakkan setelah service_id agar struktur tabel tetap rapi
            $table->json('extra_services')->nullable()->after('service_id');
            
            // Opsional: Karena tadi kita bahas soal Karpet/Barang lainnya,
            // Kita buat plate_number menjadi nullable jika sebelumnya belum.
            $table->string('plate_number')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('doosmeer_orders', function (Blueprint $table) {
            $table->dropColumn('extra_services');
            $table->string('plate_number')->nullable(false)->change();
        });
    }
};