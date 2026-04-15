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
        Schema::create('industry_credit_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('industry_id');
            $table->uuid('industry_credit_cycle_id');
            $table->string('billable_type');
            $table->uuid('billable_id');
            $table->decimal('amount', 14, 2);
            $table->enum('type', ['debit', 'credit']);
            $table->string('description')->nullable();
            $table->timestamps();
            $table->index(['billable_type', 'billable_id']);
            $table->foreign('industry_id')
                ->references('id')
                ->on('industries')
                ->cascadeOnDelete();
            $table->foreign('industry_credit_cycle_id')
                ->references('id')
                ->on('industry_credit_cycles')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('industry_credit_transactions');
    }
};
