<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doosmeer_services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name'); 
            
            // Kategori untuk mempermudah filter di form Invoicing
            $table->enum('vehicle_type', ['motor', 'mobil', 'karpet', 'lainnya'])->default('motor');
            
            $table->decimal('price', 12, 2);
            
            // Estimasi waktu dalam menit (nullable sesuai permintaan)
            // Contoh: 30 (untuk 30 menit), 60 (untuk 1 jam)
            $table->integer('estimate_time')->nullable(); 
            
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doosmeer_services');
    }
};