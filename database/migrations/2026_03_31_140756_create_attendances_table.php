<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Relasi ke User (UUID)
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->date('date'); // Tanggal absen (YYYY-MM-DD)
            $table->time('time'); // Jam absen (HH:mm:ss)
            $table->enum('type', ['masuk', 'pulang']);
            
            // Lokasi & Geofencing
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->decimal('distance', 10, 2)->comment('Jarak dalam meter dari kantor');
            $table->string('address')->nullable();

            // Status & Validasi
            $table->boolean('is_ontime')->default(true);
            $table->boolean('is_suspect')->default(false)->nullable()->comment('Indikasi fake GPS atau anomali');
            
            // Informasi Perangkat
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};