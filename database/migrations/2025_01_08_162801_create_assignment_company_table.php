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
        Schema::create('assignment_company', function (Blueprint $table) {
            $table->foreignUuid('assignment_id')
                ->constrained('assignments')
                ->onDelete('cascade');
            $table->foreignUuid('company_id')
                ->constrained('companies')
                ->onDelete('cascade');
            $table->string('label', 32);
            $table->primary(['assignment_id', 'company_id', 'label']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_company');
    }
};
