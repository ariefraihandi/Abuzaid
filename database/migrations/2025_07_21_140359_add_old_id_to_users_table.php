<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOldIdToUsersTable extends Migration
{
    /**
     * Menjalankan migration untuk menambahkan kolom old_id.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('old_id')->nullable();  // Menambahkan kolom old_id, tipe VARCHAR, dan nullable
        });
    }

    /**
     * Membalikkan migration (jika perlu).
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('old_id');  // Menghapus kolom old_id
        });
    }
}
