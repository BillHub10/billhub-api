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
        Schema::create('internal_bill_request_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('internal_bill_request_id');
            $table->uuid('company_id');
            $table->decimal('amount', 15, 2);
            $table->string('status', 50)->default('pending');
            $table->uuid('assigned_user_id')->nullable();
            $table->timestamps();

            $table->foreign('assigned_user_id')
                ->references('id')
                ->on('users');
            $table->foreign('company_id')
                ->references('id')
                ->on('companies');
            $table->foreign('internal_bill_request_id')
                ->references('id')
                ->on('internal_bill_requests')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internal_bill_request_items');
    }
};
