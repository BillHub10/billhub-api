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
        Schema::create('sat_regimes', function (Blueprint $table) {
            $table->string('id', 3)->primary();
            $table->string('name');
            $table->enum('entity_type', ['individual', 'legal_entity'])->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sat_regimes');
    }
};
