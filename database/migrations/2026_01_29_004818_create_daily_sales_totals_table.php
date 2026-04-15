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
        Schema::create('daily_sales_totals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->date('date');
            $table->decimal('complements_total', 15, 2)->default(0);
            $table->decimal('credit_payment_total', 15, 2)->default(0);
            $table->decimal('immediate_payment_total', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(['company_id', 'date']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_sales_totals');
    }
};
