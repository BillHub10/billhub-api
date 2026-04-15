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
        Schema::create('microsip_databases', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('full_path')->unique();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamp('last_modified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('microsip_databases');
    }
};
