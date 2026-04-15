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
        Schema::create('document_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('company_id');

            $table->text('description')->nullable();

            $table->timestamp('expiring_at')->nullable();

            // Polymorphic causer
            $table->uuid('causer_id')->nullable();
            $table->string('causer_type')->nullable();

            $table->string('link')->nullable();
            $table->string('token')->nullable();

            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');

            // Index for polymorphic relation
            $table->index(['causer_id', 'causer_type']);
            $table->index('company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_requests');
    }
};
