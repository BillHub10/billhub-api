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
        Schema::create('bill_concept', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('bill_id')->constrained('bills')->onDelete('cascade');
            $table->foreignId('concept_id')->constrained('concepts')->onDelete('cascade');
            $table->integer('qty');
            $table->string('description');
            $table->decimal('discount', 10, 2);
            $table->decimal('amount', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax', 10, 2);
            $table->decimal('total', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bill_concept');
    }
};
