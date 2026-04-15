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
        Schema::create('fee_template', function (Blueprint $table) {
            $table->foreignUuid('fee_id')
                ->constrained('fees')
                ->onDelete('cascade');
            $table->foreignUuid('template_id')
                ->constrained('templates')
                ->onDelete('cascade');
            $table->primary(['fee_id', 'template_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_template');
    }
};
