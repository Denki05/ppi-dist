<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLoginGpsLogsTable extends Migration
{
    public function up()
    {
        Schema::create('login_gps_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index();
            $table->string('login_method', 20);
            $table->dateTime('login_at')->index();
            $table->date('local_login_date')->index();
            $table->string('timezone', 64);
            $table->string('timezone_label', 20);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy_meters', 10, 2)->nullable();
            $table->dateTime('location_captured_at')->nullable();
            $table->string('location_status', 20);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->index(['user_id', 'local_login_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('login_gps_logs');
    }
}
