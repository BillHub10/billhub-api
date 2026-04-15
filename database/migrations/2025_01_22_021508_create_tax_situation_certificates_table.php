<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tax_situation_certificates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('id_cif', 12)->index();
            $table->uuid('company_id')->index();
            $table->uuid('document_id')->index();
            $table->string('alias', 255);
            $table->string('name', 255);
            $table->string('trade_name', 255);
            $table->string('rfc', 13);
            $table->string('regime', 255)->nullable();
            $table->date('start_date')->nullable();
            $table->date('last_updated_date')->nullable();
            $table->string('address_type', 50)->nullable();
            $table->string('address_street_name', 255)->nullable();
            $table->string('address_ext_num', 50)->nullable();
            $table->string('address_int_num', 50)->nullable();
            $table->string('address_zipcode', 10)->nullable();
            $table->string('address_state', 255)->nullable();
            $table->string('address_city', 255)->nullable();
            $table->string('address_neighborhood', 255)->nullable();
            $table->string('address_cross_street_1', 255)->nullable();
            $table->string('address_cross_street_2', 255)->nullable();
            $table->timestamps();
            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->onDelete('cascade');
            $table->foreign('document_id')
                ->references('id')
                ->on('documents')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_situation_certificates');
    }
};
