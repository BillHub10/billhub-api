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
        Schema::create('help_desk_client', function (Blueprint $table) {
            $table->foreignUuid('help_desk_id')
                ->constrained('help_desks')
                ->onDelete('cascade');
            $table->foreignUuid('client_id')
                ->constrained('clients')
                ->onDelete('cascade');
            $table->string('type', 32)->nullable();
            $table->primary(['help_desk_id', 'client_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('help_desk_client');
    }
};
