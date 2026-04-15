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
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('from_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignUuid('to_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('to_external_account_id')->nullable();
            $table->string('to_external_account_name')->nullable();
            $table->uuid('tracking_id');
            $table->enum('transfer_type', ['internal', 'clabe', 'debit_card', 'amex'])->nullable();
            $table->string('bank_id', 3)->nullable()->index();
            $table->enum('type', ['deposit', 'withdrawal', 'transfer', 'payment'])->nullable(false);
            $table->enum('status', ['pending', 'completed', 'reverted'])->nullable(false);
            $table->decimal('amount', 10);
            $table->decimal('base_amount', 10)->default(0);
            $table->decimal('fee_value', 10, 3)->default(0);
            $table->string('fee_type')->nullable();
            $table->decimal('from_balance', 10)->nullable();
            $table->decimal('to_balance', 10)->nullable();
            $table->string('reference', 16);
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_commission')->default(false);
            $table->boolean('is_dispersion')->default(false);
            $table->boolean('is_assimilated')->default(false);
            $table->timestamp('completed_at', 6)->nullable();
            $table->timestamp('reverted_at', 6)->nullable();
            $table->timestamp('created_at', 6)->nullable();
            $table->timestamp('updated_at', 6)->nullable();

            $table->foreign('bank_id')->references('id')->on('banks')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
