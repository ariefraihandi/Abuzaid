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
        // Membuat tabel users
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary(); // Menggunakan UUID sebagai primary key
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('fullname')->nullable();
            $table->string('username')->unique();
            $table->string('whatsapp')->nullable();
            $table->string('role_id')->default('1');
            $table->string('image')->nullable();
            $table->string('status')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('rekening')->nullable();
            $table->integer('masa_kerja')->nullable();
            $table->string('address')->nullable();
            $table->decimal('salary', 20, 2)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->timestamps();
        });

        // Membuat tabel password_reset_tokens
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();  // Kolom email sebagai primary key
            $table->string('token');  // Kolom token untuk reset password
            $table->timestamp('created_at')->nullable();  // Waktu pembuatan token
        });

        // Membuat tabel sessions
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();  // Kolom ID session
            $table->uuid('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();  // Kolom IP Address (IPv6 support)
            $table->text('user_agent')->nullable();  // Kolom user agent
            $table->longText('payload');  // Kolom payload untuk session data
            $table->integer('last_activity')->index();  // Kolom waktu aktivitas terakhir
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Menghapus tabel users, password_reset_tokens, dan sessions
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
