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
        Schema::create('internal_bill_request_item_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('item_id');
            $table->string('action', 100);
            $table->string('old_status', 50)->nullable();
            $table->string('new_status', 50)->nullable();
            $table->string('old_value', 255)->nullable();
            $table->string('new_value', 255)->nullable();
            $table->uuid('user_id')->nullable();
            $table->timestamps();

            $table->foreign('item_id')
                ->references('id')
                ->on('internal_bill_request_items')
                ->onDelete('cascade');
            $table->foreign('user_id')
                ->references('id')
                ->on('users');
            $table->json('extra_data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internal_bill_request_item_logs');
    }
};
