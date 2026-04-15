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
        Schema::create('concept_companies', function (Blueprint $table) {
            $table->unsignedBigInteger('concept_id')
                ->constrained('concepts')
                ->onDelete('cascade');
            $table->foreignUuid('client_id')
                ->constrained('clients')
                ->onDelete('cascade');
            $table->primary(['concept_id', 'client_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('concept_companies');
    }
};
