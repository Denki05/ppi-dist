<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDailyAccessTrackingToLoginGpsLogsTable extends Migration
{
    public function up()
    {
        Schema::table('login_gps_logs', function (Blueprint $table) {
            $table->string('event_type', 32)->default('login')->after('login_method');
            $table->date('daily_access_date')->nullable()->after('local_login_date');
            $table->unique(['user_id', 'daily_access_date'], 'login_gps_daily_access_unique');
        });
    }

    public function down()
    {
        Schema::table('login_gps_logs', function (Blueprint $table) {
            $table->dropUnique('login_gps_daily_access_unique');
            $table->dropColumn(['event_type', 'daily_access_date']);
        });
    }
}
