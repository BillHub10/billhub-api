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
        Schema::create('cash_provider_company', function (Blueprint $table) {
            $table->foreignUuid('cash_provider_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignUuid('company_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['cash_provider_id', 'company_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_provider_company');
    }
};
