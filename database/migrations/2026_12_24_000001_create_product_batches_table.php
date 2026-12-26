<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateProductBatchesTable extends Migration
{
    /**
     * Master batch per produk untuk dokumen COA/MSDS.
     * no_batch disimpan sebagai string ternormalisasi karena data
     * receiving_detail.no_batch tidak selalu numerik (WO..., EA-..., multi-batch).
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('product_batches')) {
            return;
        }

        Schema::create('product_batches', function (Blueprint $table) {
            $table->bigIncrements('id');

            // master_products.id adalah varchar(50) dan bisa mengandung '/'
            // (mis. '10676/1'), jadi product_id harus string.
            $table->string('product_id', 50);
            $table->string('no_batch', 100);
            $table->text('no_batch_raw')->nullable()->comment('Nilai asli dari receiving bila sel multi-batch');
            $table->date('expired_date')->nullable()->comment('Penanda expired; wajib diisi via UI');
            $table->unsignedBigInteger('source_receiving_id')->nullable();
            $table->unsignedTinyInteger('status')->default(1);

            $table->timestamps();

            $table->unique(['product_id', 'no_batch'], 'product_batches_product_no_batch_unique');
            $table->index('product_id');
            $table->index('expired_date');
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_batches');
    }
}
