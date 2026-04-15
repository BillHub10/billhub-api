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
        Schema::create('company_sat_regime', function (Blueprint $table) {
            $table->uuid('company_id');
            $table->string('regime_id', 3);

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('regime_id')->references('id')->on('sat_regimes')->onDelete('cascade');

            $table->primary(['company_id', 'regime_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_sat_regime');
    }
};
