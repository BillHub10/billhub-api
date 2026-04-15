<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('relations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('seller_id');
            $table->foreign('seller_id')->references('id')->on('users')->cascadeOnDelete();

            $table->uuid('buyer_id');
            $table->string('buyer_type');

            $table->enum('commission_type', ['percentage', 'fixed']);
            $table->decimal('commission_value', 10, 2);

            $table->enum('commission_base', ['total', 'subtotal'])->default('total');

            $table->timestamps();

            $table->index(['buyer_id', 'buyer_type']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('relations');
    }
};
