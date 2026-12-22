<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_documents', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('slot_key', 64);
            $table->string('brand', 32);
            $table->string('doc_type', 32);

            $table->string('folder_path', 255);
            $table->string('drive_file_id', 255)->nullable();

            $table->string('filename', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 80)->nullable();

            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);

            $table->unsignedBigInteger('uploaded_by');
            $table->text('notes')->nullable();
            $table->text('deleted_reason')->nullable();

            $table->timestamps();

            $table->unique(['slot_key', 'version']);
            $table->index(['slot_key', 'is_active']);
            $table->index('brand');
            $table->index('doc_type');
            $table->index('uploaded_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_documents');
    }
}
