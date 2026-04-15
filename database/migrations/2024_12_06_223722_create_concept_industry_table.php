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
        Schema::create('concept_industry', function (Blueprint $table) {
            $table->unsignedBigInteger('concept_id')
                ->constrained('concepts')
                ->onDelete('cascade');
            $table->foreignUuid('industry_id')
                ->constrained('industries')
                ->onDelete('cascade');
            $table->primary(['concept_id', 'industry_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('concept_industry');
    }
};
