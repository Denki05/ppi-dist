<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReceivedAtToProductBatches extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('product_batches', function (Blueprint $table) {
            // Tanggal receiving di-ACC untuk batch ini (dari receiving.acc_at,
            // fallback pbm_date/created_at). Dibutuhkan sebagai penanda umur batch.
            $table->date('received_at')->nullable()->after('expired_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropColumn('received_at');
        });
    }
}
