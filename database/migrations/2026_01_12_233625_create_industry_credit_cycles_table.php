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
        Schema::create('industry_credit_cycles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('industry_id');
            $table->date('period');
            $table->decimal('credit_limit', 14, 2);
            $table->decimal('credit_used', 14, 2)->default(0);
            $table->decimal('credit_available', 14, 2);
            $table->timestamps();
            $table->unique(['industry_id', 'period']);
            $table->foreign('industry_id')
                ->references('id')
                ->on('industries')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('industry_credit_cycles');
    }
};
