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
        Schema::create('assignment_help_desk', function (Blueprint $table) {
            $table->foreignUuid('assignment_id')
                ->constrained('assignments')
                ->onDelete('cascade');
            $table->foreignUuid('help_desk_id')
                ->constrained('help_desks')
                ->onDelete('cascade');
            $table->primary(['assignment_id', 'help_desk_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_help_desk');
    }
};
