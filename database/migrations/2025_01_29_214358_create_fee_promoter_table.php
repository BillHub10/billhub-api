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
        Schema::create('fee_promoter', function (Blueprint $table) {
            $table->foreignUuid('fee_id')
                ->constrained('fees')
                ->onDelete('cascade');
            $table->foreignUuid('client_id')
                ->constrained('clients')
                ->onDelete('cascade');
            $table->primary(['fee_id', 'client_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_promoter');
    }
};
