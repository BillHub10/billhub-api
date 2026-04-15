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
        Schema::create('sat_article_69b_list', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('index');

            $table->string('rfc', 20)->index();
            $table->string('name', 1024);
            $table->string('status')->nullable();

            // Presumption (SAT)
            $table->string('sat_presumption_office')->nullable();
            $table->date('sat_presumption_published_at')->nullable();

            // Presumption (DOF)
            $table->string('dof_presumption_office')->nullable();
            $table->date('dof_presumption_published_at')->nullable();

            // Disproved (SAT)
            $table->string('sat_disproved_office')->nullable();
            $table->date('sat_disproved_published_at')->nullable();

            // Disproved (DOF)
            $table->string('dof_disproved_office')->nullable();
            $table->date('dof_disproved_published_at')->nullable();

            // Definitive (SAT)
            $table->string('sat_definitive_office')->nullable();
            $table->date('sat_definitive_published_at')->nullable();

            // Definitive (DOF)
            $table->string('dof_definitive_office')->nullable();
            $table->date('dof_definitive_published_at')->nullable();

            // Favorable Judgment (SAT)
            $table->string('sat_favorable_judgment_office')->nullable();
            $table->date('sat_favorable_judgment_published_at')->nullable();

            // Favorable Judgment (DOF)
            $table->string('dof_favorable_judgment_office')->nullable();
            $table->date('dof_favorable_judgment_published_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sat_article_69b_list');
    }
};
