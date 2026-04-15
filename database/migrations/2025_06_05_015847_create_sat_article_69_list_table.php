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
        Schema::create('sat_article_69_list', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('index');
            $table->string('rfc', 20)->index();
            $table->string('name', 1024);
            $table->string('person_type', 5);
            $table->string('status', 50);
            $table->date('published_at');
            $table->string('state', 100);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sat_article_69_list');
    }
};
