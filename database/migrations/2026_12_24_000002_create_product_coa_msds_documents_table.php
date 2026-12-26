<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateProductCoaMsdsDocumentsTable extends Migration
{
    /**
     * Dokumen COA/MSDS per (produk, batch, jenis dokumen) dengan versioning.
     * File disimpan di storage privat modul transaksi; hanya versi is_active
     * yang dapat diunduh — versi lama tampil di history tanpa bisa diunduh.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('product_coa_msds_documents')) {
            return;
        }

        Schema::create('product_coa_msds_documents', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('product_id', 50);
            $table->unsignedBigInteger('batch_id');
            $table->string('doc_type', 10)->comment('coa | msds');

            $table->string('file_path', 500);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 80)->nullable();

            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);

            $table->unsignedBigInteger('uploaded_by');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['product_id', 'batch_id', 'doc_type', 'version'], 'pcmd_unique_version');
            $table->index(['product_id', 'batch_id', 'doc_type', 'is_active'], 'pcmd_active_lookup');
            $table->index('product_id');
            $table->index('batch_id');
            $table->index('uploaded_by');
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_coa_msds_documents');
    }
}
