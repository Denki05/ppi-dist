<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReceivingQtyRevisionsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('receiving_qty_revisions')) {
            return;
        }

        Schema::create('receiving_qty_revisions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('receiving_id');
            $table->unsignedBigInteger('receiving_detail_id');
            $table->string('receiving_code', 100);
            $table->string('product_packaging_id', 100);
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('old_quantity_ri', 16, 2);
            $table->decimal('new_quantity_ri', 16, 2);
            $table->decimal('delta', 16, 4);
            $table->decimal('old_quantity_po', 16, 2);
            $table->decimal('old_selisih', 16, 2);
            $table->decimal('new_selisih', 16, 2);
            $table->decimal('old_stock', 16, 2)->nullable();
            $table->decimal('new_stock', 16, 2)->nullable();
            $table->text('reason');
            $table->string('qc_mode', 30);
            $table->longText('before_snapshot')->nullable();
            $table->longText('after_snapshot')->nullable();
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['receiving_id', 'receiving_detail_id']);
            $table->index(['product_packaging_id', 'warehouse_id']);
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('receiving_qty_revisions');
    }
}
