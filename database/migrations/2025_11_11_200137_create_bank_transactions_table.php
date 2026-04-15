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
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('bank_id', 3);

            $table->date('date');
            $table->time('time')->nullable();
            $table->enum('type', ['credit', 'debit']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance', 15, 2);
            $table->string('description', 1024);
            $table->string('reference')->nullable();
            $table->string('account_number', 12)->nullable();

            $table->string('beneficiary_name')->nullable();
            $table->string('beneficiary_account')->nullable();

            $table->string('tracking_key')->nullable();
            $table->json('raw_data')->nullable();
            $table->string('checksum', 64)->unique();

            $table->timestamp('transaction_created_at')->nullable();

            $table->timestamps(6);

            $table->index(['bank_id', 'date']);
            $table->index(['reference', 'bank_id']);
            $table->index('beneficiary_name');
            $table->index('beneficiary_account');

            $table->foreign('bank_id')
                ->references('id')
                ->on('banks')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
