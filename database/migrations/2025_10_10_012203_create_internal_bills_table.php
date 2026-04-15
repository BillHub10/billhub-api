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
        Schema::create('internal_bills', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('issuer_company_id')
                ->constrained('companies')
                ->cascadeOnDelete();
            $table->foreignUuid('receiver_company_id')
                ->constrained('companies')
                ->cascadeOnDelete();
            $table->foreignUuid('assigned_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->uuid('payment_id')->nullable();
            $table->string('internal_id', 16)->unique();
            $table->enum('type', ['single', 'package']);
            $table->timestamps();
            $table->foreign('payment_id')
                ->references('id')
                ->on('payments')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internal_bills');
    }
};
