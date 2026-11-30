<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEnrichmentCandidatesTable extends Migration
{
    public function up()
    {
        Schema::table('fragrance_references', function (Blueprint $table) {
            $table->unsignedInteger('revision')->default(0);
        });

        Schema::create('enrichment_candidates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('fragrance_reference_id');
            $table->foreign('fragrance_reference_id')->references('id')->on('fragrance_references')->onDelete('restrict');
            $table->unsignedBigInteger('enrichment_log_id')->nullable();
            $table->foreign('enrichment_log_id')->references('id')->on('enrichment_logs')->onDelete('set null');
            $table->unsignedInteger('base_revision');
            $table->string('status', 20)->default('pending');
            $table->longText('payload');
            $table->longText('validation');
            $table->longText('products');
            $table->longText('previous_snapshot')->nullable();
            $table->longText('reviewed_sources')->nullable();
            $table->integer('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->index(['fragrance_reference_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('enrichment_candidates');
        Schema::table('fragrance_references', function (Blueprint $table) {
            $table->dropColumn('revision');
        });
    }
}
