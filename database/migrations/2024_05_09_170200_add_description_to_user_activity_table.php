<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDescriptionToUserActivityTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('users_activity', function (Blueprint $table) {
            $table->text('description')->nullable()->after('device_info');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('users_activity', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
}
