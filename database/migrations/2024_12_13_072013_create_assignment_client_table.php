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
        Schema::create('assignment_client', function (Blueprint $table) {
            $table->foreignUuid('assignment_id')
                ->constrained('assignments')
                ->onDelete('cascade');
            $table->foreignUuid('client_id')
                ->constrained('clients')
                ->onDelete('cascade');
            $table->string('type', 32);
            $table->primary(['assignment_id', 'client_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_client');
    }
};
