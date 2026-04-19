<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doosmeer_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Data Utama
            $table->string('name');
            $table->string('phone')->nullable();
            
            // Field Tambahan (Semua Nullable)
            $table->enum('member_type', ['reguler', 'vip', 'member'])->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->text('address')->nullable();
            
            // Tracking Manual (Sesuai permintaan sebelumnya)
            $table->integer('total_wash_count')->default(0);
            $table->integer('loyalty_points')->default(0);
            
            $table->text('notes')->nullable();
            $table->timestamp('last_visit_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doosmeer_customers');
    }
};
