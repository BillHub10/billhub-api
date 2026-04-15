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
        Schema::create('internal_bill_request_area_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('internal_bill_request_id');
            $table->unsignedBigInteger('area_id');
            $table->unsignedBigInteger('status_id');
            $table->uuid('assigned_user_id')->nullable();
            $table->uuid('completed_by')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->foreign('internal_bill_request_id', 'fk_ibr_req')
            ->references('id')
                ->on('internal_bill_requests')
                ->cascadeOnDelete();
            $table->foreign('area_id', 'fk_ibr_area')
            ->references('id')
                ->on('areas')
                ->cascadeOnDelete();
            $table->foreign('status_id', 'fk_ibr_status')
            ->references('id')
                ->on('statuses')
                ->cascadeOnDelete();
            $table->foreign('assigned_user_id', 'fk_ibr_assigned_user')
            ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->foreign('completed_by', 'fk_ibr_completed_by')
            ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internal_bill_request_area_statuses');
    }
};
