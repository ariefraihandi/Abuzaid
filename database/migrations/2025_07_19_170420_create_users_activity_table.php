<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersActivityTable extends Migration
{
    public function up()
    {
        Schema::create('users_activity', function (Blueprint $table) {
            $table->id();  // ID untuk tabel users_activity
            $table->uuid('user_id');  // Menggunakan UUID yang sesuai dengan user_id di tabel users
            $table->string('activity');
            $table->string('ip_address');
            $table->text('device_info');
            $table->text('description')->nullable();
            $table->timestamps();  // created_at dan updated_at

            // Menambahkan indeks pada user_id tanpa foreign key
            $table->index('user_id');  // Menambahkan indeks pada user_id
        });
    }

    public function down()
    {
        Schema::dropIfExists('users_activity');
    }
}
