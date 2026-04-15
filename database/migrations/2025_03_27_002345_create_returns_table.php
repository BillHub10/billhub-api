<?php

use App\Models\BillReturn;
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
        Schema::create('returns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('bill_id')->constrained('bills')->onDelete('cascade');
            $table->enum('type', BillReturn::$types);
            $table->enum('currency', BillReturn::$currencies)->default('MXN');
            $table->string('bank_name', 255)->nullable();
            $table->string('to_external_account_name', 255)->nullable();
            $table->string('to_external_account_id', 255)->nullable(); // Custom validation for CLABE/Card Number
            $table->enum('transfer_type', BillReturn::$transferTypes)->nullable();
            $table->unsignedBigInteger('reference')->nullable();

            $table->string('recipient', 255)->nullable();
            $table->enum('delivery_type', BillReturn::$deliveryTypes)->nullable();
            $table->string('delivery_address', 255)->nullable();
            $table->string('delivery_schedule', 11)->nullable();
            $table->unsignedInteger('denomination')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('returns');
    }
};
