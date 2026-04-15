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
        Schema::create('internal_bill_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('type', ['single', 'package'])->index();
            $table->uuid('receiver_company_id')->nullable();
            $table->uuid('provider_id')->nullable();
            $table->uuid('bank_account_id')->nullable();
            $table->decimal('requested_amount', 15, 2)->nullable();
            $table->integer('hours')->nullable();
            $table->timestamps();
            $table->foreign('receiver_company_id')
                ->references('id')
                ->on('companies')
                ->nullOnDelete();
            $table->foreign('provider_id')
                ->references('id')
                ->on('cash_providers')
                ->nullOnDelete();
            $table->foreign('bank_account_id')
                ->references('id')
                ->on('bank_accounts')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internal_bill_requests');
    }
};
