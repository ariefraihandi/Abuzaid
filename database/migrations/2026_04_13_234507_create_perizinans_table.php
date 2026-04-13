<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perizinans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Menghubungkan ke tabel users (UUID)
            $table->foreignUuid('user_id')->constrained('users')->onDelete('cascade');
            
            $table->enum('type', ['Sakit', 'Izin', 'Cuti', 'Dispensasi']);
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            
            // Kolom pendukung
            $table->string('attachment')->nullable(); // Foto surat dokter/izin
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Approved');
            $table->uuid('created_by')->nullable(); // ID Admin yang input
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perizinans');
    }
};