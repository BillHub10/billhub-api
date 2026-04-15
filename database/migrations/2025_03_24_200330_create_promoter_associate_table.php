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
        Schema::create('promoter_associate', function (Blueprint $table) {
            $table->foreignUuid('promoter_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->foreignUuid('associate_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->string('role');
            $table->primary(['promoter_id', 'associate_id', ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promoter_associate');
    }
};
